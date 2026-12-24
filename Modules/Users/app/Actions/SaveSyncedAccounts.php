<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Core\Data\SyncChange;
use Modules\Core\Data\SyncLoss;
use Modules\Core\Data\SyncProblem;
use Modules\Core\Data\SyncResult;
use Modules\Core\Enums\SyncAction;
use Modules\Core\Enums\SyncProblemCode;
use Modules\Users\Contracts\SyncsOrgUnits;
use Modules\Users\Data\SyncedPerson;
use Modules\Users\Enums\AccountSource;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Models\StaffRoleAssignment;
use Modules\Users\Models\User;
use Modules\Users\Services\BuildSearchText;
use Modules\Users\Services\KnownAccounts;
use Modules\Users\Services\RoleStore;
use Modules\Users\Services\SyncedPersonColumns;

/**
 * Creates and updates the accounts of one group of people from the student system. See SyncsAccounts.
 *
 * People are matched by their id in the student system. The first time, an account that is already in Kani is found by
 * its student or staff number. Names and email addresses never match anybody: two people can share them.
 */
final readonly class SaveSyncedAccounts
{
    public function __construct(
        private SyncsOrgUnits $units,
        private SyncedPersonColumns $columns,
        private BuildSearchText $searchText,
        private RoleStore $roles,
    ) {}

    /**
     * @param  list<SyncedPerson>  $people
     */
    public function handle(array $people): SyncResult
    {
        return DB::transaction(function () use ($people): SyncResult {
            $changes = [];
            $problems = [];
            $losses = [];
            $units = $this->units->ids(array_values(array_filter(array_map(fn (SyncedPerson $person): string => $person->unitCode ?? '', $people))));
            $known = $this->known($people);

            foreach ($people as $person) {
                $owned = $this->columns->owned($person);
                $invalid = $this->columns->invalid($owned);

                if ($invalid !== null) {
                    $problems[] = $this->problem(SyncProblemCode::RecordInvalid, $person, details: ['field' => $invalid]);

                    continue;
                }

                $user = $known->with('sis_person_id', $person->id) ?? $this->unlinked($known, $owned);

                if ($user?->anonymised_at !== null) {
                    $problems[] = new SyncProblem(SyncProblemCode::AccountErased, $person->id, $user->id);

                    continue;
                }

                // Student systems keep everybody who ever studied there. Kani doesn't need an account for them.
                if (! $user instanceof User && $person->status !== AccountStatus::Active) {
                    continue;
                }

                if (! $user instanceof User && ! $this->columns->isUsername($this->columns->username($owned))) {
                    $problems[] = $this->problem(SyncProblemCode::RecordInvalid, $person, details: ['field' => 'username']);

                    continue;
                }

                foreach (['student_number', 'staff_number'] as $column) {
                    if (isset($owned[$column]) && $known->isTaken($column, $owned[$column], $user)) {
                        $problems[] = $this->problem(SyncProblemCode::NumberTaken, $person, $user?->id, ['number' => $owned[$column]]);
                        unset($owned[$column]);
                    }
                }

                $username = $this->columns->username($owned);

                if (! $user instanceof User && ($username === '' || $known->isTaken('username', $username))) {
                    // Without a number of their own, the person has been reported above.
                    if ($username !== '') {
                        $problems[] = $this->problem(SyncProblemCode::UsernameTaken, $person, details: ['number' => $username]);
                    }

                    continue;
                }

                $unitId = $units[$person->unitCode ?? ''] ?? null;

                if ($person->unitCode !== null && $unitId === null) {
                    $problems[] = $this->problem(SyncProblemCode::UnitUnknown, $person, $user?->id, ['unit' => $person->unitCode]);
                }

                $attributes = [...$owned, ...$unitId === null ? [] : ['home_org_unit_id' => $unitId]];

                if ($user?->managed_by === AccountSource::Manual) {
                    [$change, $problem] = $this->link($user, $person, $attributes);
                } else {
                    [$contact, $contactProblems] = $this->contact($person, $known, $user);
                    $problems = [...$problems, ...$contactProblems];
                    $attributes = [...$attributes, ...$contact];
                    [$user, $change] = $user instanceof User
                        ? $this->update($user, $person, $attributes)
                        : $this->create($person, [...$attributes, 'username' => $username]);
                    $known->remember($user);
                    $problem = null;

                    if ($person->status !== AccountStatus::Active && $this->isOpen($user)) {
                        if ($user->staffRoles->contains(fn (StaffRoleAssignment $held): bool => $held->role->isSiteWide())) {
                            $problem = $this->problem(SyncProblemCode::AdministratorKept, $person, $user->id);
                        } else {
                            $losses[] = new SyncLoss($user->id, $person->id, $person->status->value);
                        }
                    }
                }

                $changes = [...$changes, ...array_filter([$change])];
                $problems = [...$problems, ...array_filter([$problem])];
            }

            return new SyncResult($changes, $problems, $losses);
        });
    }

    /**
     * @param  list<SyncedPerson>  $people
     */
    private function known(array $people): KnownAccounts
    {
        $values = ['sis_person_id' => [], 'student_number' => [], 'staff_number' => [], 'username' => [], 'email' => []];

        foreach ($people as $person) {
            $owned = $this->columns->owned($person);
            $email = $this->columns->email($person);

            $values['sis_person_id'][] = $person->id;
            $values['username'][] = $this->columns->username($owned);

            foreach (['student_number' => $owned['student_number'] ?? null, 'staff_number' => $owned['staff_number'] ?? null, 'email' => $email] as $column => $value) {
                if (is_string($value)) {
                    $values[$column][] = $value;
                }
            }
        }

        return KnownAccounts::find($values);
    }

    /**
     * An account from before the student system was connected, such as one imported from Moodle.
     *
     * @param  array<string, string>  $owned
     */
    private function unlinked(KnownAccounts $known, array $owned): ?User
    {
        foreach (['student_number', 'staff_number'] as $column) {
            $user = $known->with($column, $owned[$column] ?? null);

            if ($user instanceof User && $user->sis_person_id === null) {
                return $user;
            }
        }

        return null;
    }

    /**
     * Staff manage this account by hand. It only learns who it is, so that the person gets into their courses.
     *
     * @param  array<string, mixed>  $attributes
     * @return array{SyncChange|null, SyncProblem|null}
     */
    private function link(User $user, SyncedPerson $person, array $attributes): array
    {
        $different = array_keys(array_filter($attributes, fn (mixed $value, string $column): bool => $user->getAttribute($column) !== $value, ARRAY_FILTER_USE_BOTH));
        $problem = $different === []
            ? null
            : $this->problem(SyncProblemCode::ManualAccountKept, $person, $user->id, ['fields' => implode(', ', $different)]);

        if ($user->sis_person_id !== null) {
            return [null, $problem];
        }

        $user->update(['sis_person_id' => $person->id, 'sis_synced_at' => now()]);

        return [new SyncChange(SyncAction::Adopted, $user->id, $person->id, ['sis_person_id' => null], ['sis_person_id' => $person->id]), $problem];
    }

    /**
     * People may change these two themselves in Kani, so they are only filled in when they are empty.
     *
     * @return array{array<string, string>, list<SyncProblem>}
     */
    private function contact(SyncedPerson $person, KnownAccounts $known, ?User $user): array
    {
        $columns = [];
        $problems = [];
        $email = $user?->email === null ? $this->columns->email($person) : null;
        $phone = $user?->phone === null ? $this->columns->phone($person) : null;

        if (is_string($email) && $known->isTaken('email', $email, $user)) {
            $problems[] = $this->problem(SyncProblemCode::EmailTaken, $person, $user?->id);
        } elseif (is_string($email)) {
            $columns['email'] = $email;
        }

        if (is_string($phone)) {
            $columns['phone'] = $phone;
        }

        $unusable = array_keys(array_filter(['email' => $email, 'phone' => $phone], fn (mixed $value): bool => $value === false));

        if ($unusable !== []) {
            $problems[] = $this->problem(SyncProblemCode::ContactUnusable, $person, $user?->id, ['fields' => implode(', ', $unusable)]);
        }

        return [$columns, $problems];
    }

    /**
     * The person has no password yet, so the account waits to be activated.
     *
     * @param  array<string, mixed>  $attributes
     * @return array{User, SyncChange}
     */
    private function create(SyncedPerson $person, array $attributes): array
    {
        $user = User::query()->create([
            'student_number' => null,
            'staff_number' => null,
            'email' => null,
            ...$attributes,
            'name_search' => $this->searchText->from($attributes),
            'status' => AccountStatus::Pending,
            'managed_by' => AccountSource::Sis,
            'sis_person_id' => $person->id,
            'sis_synced_at' => now(),
        ])->setRelation('staffRoles', new Collection);

        return [$user, new SyncChange(SyncAction::Created, $user->id, $person->id)];
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{User, SyncChange|null}
     */
    private function update(User $user, SyncedPerson $person, array $attributes): array
    {
        $action = $user->managed_by === AccountSource::Sis ? SyncAction::Updated : SyncAction::Adopted;
        $user->fill([...$attributes, 'managed_by' => AccountSource::Sis, 'sis_person_id' => $person->id]);

        if ($person->status === AccountStatus::Active && $user->status_reason === User::CLOSED_BY_STUDENT_SYSTEM && ! $this->isOpen($user)) {
            $action = SyncAction::Reactivated;
            $user->fill([
                'status' => $user->password === null ? AccountStatus::Pending : AccountStatus::Active,
                'status_reason' => null,
                'status_changed_at' => now(),
                'status_changed_by' => null,
            ]);
            $this->roles->forget($user->id);
        }

        if ($user->isClean()) {
            return [$user, null];
        }

        $before = [];
        $after = [];

        foreach (array_keys(array_diff_key($user->getDirty(), ['status_reason' => 1, 'status_changed_at' => 1, 'status_changed_by' => 1])) as $column) {
            $before[$column] = $user->getRawOriginal($column);
            $after[$column] = $user->getAttributes()[$column];
        }

        $user->fill(['name_search' => $this->searchText->of($user), 'sis_synced_at' => now()])->save();

        return [$user, new SyncChange($action, $user->id, $person->id, $before, $after)];
    }

    private function isOpen(User $user): bool
    {
        return in_array($user->status, [AccountStatus::Active, AccountStatus::Pending], true);
    }

    /**
     * Names the person, so that staff can find them in the student system.
     *
     * @param  array<string, string>  $details
     */
    private function problem(SyncProblemCode $code, SyncedPerson $person, ?int $userId = null, array $details = []): SyncProblem
    {
        return new SyncProblem($code, $person->id, $userId, details: [
            ...$details,
            'name' => implode(' ', array_filter([$person->givenName, $person->fatherName, $person->familyName ?? $person->grandfatherName])),
        ]);
    }
}
