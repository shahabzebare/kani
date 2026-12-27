<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Modules\Core\Contracts\SearchText;
use Modules\Users\Contracts\StaffAccess;
use Modules\Users\Data\AccountKeys;
use Modules\Users\Data\AccountNote;
use Modules\Users\Data\AccountPlan;
use Modules\Users\Data\Reach;
use Modules\Users\Data\SyncedPerson;
use Modules\Users\Data\UploadedPerson;
use Modules\Users\Enums\Ability;
use Modules\Users\Enums\AccountSource;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Enums\UploadAction;
use Modules\Users\Enums\UploadNote;
use Modules\Users\Models\User;

/**
 * Decides what each row of an uploaded file does. See UploadsAccounts for the rules.
 */
final readonly class DraftAccounts
{
    private const array NUMBERS = ['student_number', 'staff_number'];

    /** Excel removes the zeros at the start of a number. This many are looked for. */
    private const int LOST_ZEROS = 3;

    public function __construct(
        private StaffAccess $access,
        private AccountRank $rank,
        private OrgTree $tree,
        private SyncedPersonColumns $columns,
        private NormaliseText $normalise,
        private SearchText $searchText,
    ) {}

    public function keys(UploadedPerson $person): AccountKeys
    {
        $owned = $this->owned($person);
        $numbers = array_filter([
            'student' => $owned['student_number'] ?? '',
            'staff' => $owned['staff_number'] ?? '',
            'username' => $this->username($person, $owned),
        ], fn (string $number): bool => $number !== '');

        return new AccountKeys(
            array_map(fn (string $kind, string $number): string => $kind.':'.$this->withoutZeros($number), array_keys($numbers), array_values($numbers)),
            $this->columns->email($this->synced($person)) ?: null,
        );
    }

    /**
     * @param  list<UploadedPerson>  $people
     * @param  bool  $locks  true when the accounts will be changed
     * @return list<AccountDraft> in the same order
     */
    public function of(array $people, int $staffId, bool $locks): array
    {
        $known = $this->known($people, $locks);
        $units = new UploadUnits($this->tree, $this->normalise, $this->searchText);
        $reach = $this->access->reach($staffId, Ability::ManageUsers);

        return array_map(fn (UploadedPerson $person): AccountDraft => $this->draft($person, $known, $units, $reach, $staffId), $people);
    }

    private function draft(UploadedPerson $person, KnownAccounts $known, UploadUnits $units, Reach $reach, int $staffId): AccountDraft
    {
        $owned = $this->owned($person);
        $username = $this->username($person, $owned);
        // The name is looked at below, because only a new account needs one.
        $invalid = $this->columns->invalid(['given_name' => '-', ...$owned]);

        if ($username === '') {
            return $this->refuse(UploadNote::NumberMissing);
        }

        if ($invalid !== null) {
            return $this->refuse(UploadNote::ValueInvalid, ['field' => $invalid]);
        }

        $matches = [];

        foreach (['student_number' => $owned['student_number'] ?? null, 'staff_number' => $owned['staff_number'] ?? null, 'username' => $person->username === null ? null : $username] as $column => $value) {
            $match = $known->with($column, $value);

            if ($match instanceof User) {
                $matches[$match->id] = $match;
            }
        }

        if (count($matches) > 1) {
            return $this->refuse(UploadNote::TwoAccounts);
        }

        $user = array_first($matches);
        [$unitId, $problem] = $this->unit($person, $units, $reach);

        return $user instanceof User
            ? $this->update($user, $person, $owned, $known, $reach, $staffId, $unitId, $problem)
            : $this->create($person, $owned, $username, $known, $unitId, $problem);
    }

    /**
     * @param  array<string, string>  $owned
     */
    private function create(UploadedPerson $person, array $owned, string $username, KnownAccounts $known, ?int $unitId, ?AccountNote $problem): AccountDraft
    {
        foreach (self::NUMBERS as $column) {
            foreach ($this->zeroVariants($owned[$column] ?? '') as $variant) {
                if ($known->with($column, $variant) instanceof User) {
                    return $this->refuse(UploadNote::ZerosDiffer, ['number' => $variant]);
                }
            }
        }

        if (! isset($owned['given_name'])) {
            return $this->refuse(UploadNote::NameMissing);
        }

        if (! $this->columns->isUsername($username)) {
            return $this->refuse(UploadNote::UsernameInvalid, ['username' => $username]);
        }

        if ($known->isTaken('username', $username)) {
            return $this->refuse(UploadNote::UsernameTaken, ['username' => $username]);
        }

        if ($problem instanceof AccountNote || $unitId === null) {
            return $problem instanceof AccountNote ? $this->refuse($problem->code, $problem->params) : $this->refuse(UploadNote::UnitMissing);
        }

        [$contact, $notes] = $this->contact($person, $known, null);

        if (! isset($owned['father_name'])) {
            $notes[] = new AccountNote(UploadNote::FatherMissing);
        }

        $columns = [...$owned, ...$contact, 'username' => $username, 'home_org_unit_id' => $unitId];

        return new AccountDraft(
            new AccountPlan(UploadAction::Create, notes: $notes, fingerprint: $this->fingerprint(UploadAction::Create, null, $columns)),
            columns: $columns,
        );
    }

    /**
     * @param  array<string, string>  $owned
     */
    private function update(User $user, UploadedPerson $person, array $owned, KnownAccounts $known, Reach $reach, int $staffId, ?int $unitId, ?AccountNote $problem): AccountDraft
    {
        // First, so that nothing else tells the reader about an account that isn't theirs.
        if (! $reach->includes($user->home_org_unit_id) || ! $this->rank->isBelow($user, $staffId)) {
            return $this->refuse(UploadNote::AccountNotYours);
        }

        if ($user->anonymised_at !== null) {
            return $this->refuse(UploadNote::AccountErased);
        }

        if ($user->managed_by === AccountSource::Sis) {
            return new AccountDraft(new AccountPlan(UploadAction::Unchanged, $user->id, notes: [new AccountNote(UploadNote::FromStudentSystem)]), $user);
        }

        foreach (self::NUMBERS as $column) {
            $number = $user->getAttribute($column);

            if (is_string($number) && isset($owned[$column]) && $number !== $owned[$column]) {
                return $this->refuse(UploadNote::NumberDiffers, ['number' => $number], $user->id);
            }
        }

        if ($problem instanceof AccountNote) {
            return $this->refuse($problem->code, $problem->params, $user->id);
        }

        [$contact, $notes] = $this->contact($person, $known, $user);

        if ($person->username !== null && $this->username($person, $owned) !== $user->username) {
            $notes[] = new AccountNote(UploadNote::UsernameKept, ['username' => $user->username]);
        }

        if (in_array($user->status, [AccountStatus::Suspended, AccountStatus::Archived], true)) {
            $notes[] = new AccountNote(UploadNote::AccountClosed, ['status' => $user->status->value]);
        }

        $changes = [];
        // The default unit is only for new accounts.
        $wanted = [...$owned, ...$contact, ...$person->unit === null || $unitId === null ? [] : ['home_org_unit_id' => $unitId]];

        foreach ($wanted as $column => $value) {
            $old = $user->getAttribute($column);

            if ($old !== $value) {
                $changes[$column] = [is_string($old) || is_int($old) ? (string) $old : null, (string) $value];
            }
        }

        $action = $changes === [] ? UploadAction::Unchanged : UploadAction::Update;
        $columns = array_intersect_key($wanted, $changes);

        return new AccountDraft(new AccountPlan($action, $user->id, $changes, $notes, $this->fingerprint($action, $user->id, $changes)), $user, $columns);
    }

    /**
     * Another person may have the same number of the other kind, but not the same username.
     *
     * @param  list<UploadedPerson>  $people
     */
    private function known(array $people, bool $locks): KnownAccounts
    {
        $values = ['student_number' => [], 'staff_number' => [], 'username' => [], 'email' => []];

        foreach ($people as $person) {
            $owned = $this->owned($person);
            $email = $this->columns->email($this->synced($person));
            $values['username'][] = $this->username($person, $owned);

            if (is_string($email)) {
                $values['email'][] = $email;
            }

            foreach (self::NUMBERS as $column) {
                if (isset($owned[$column])) {
                    $values[$column] = [...$values[$column], $owned[$column], ...$this->zeroVariants($owned[$column])];
                }
            }
        }

        return KnownAccounts::find($values, $locks);
    }

    /**
     * @return array{int|null, AccountNote|null} the unit the row names, or the default one
     */
    private function unit(UploadedPerson $person, UploadUnits $units, Reach $reach): array
    {
        if ($person->unit === null) {
            return [$reach->includes($person->defaultUnitId) ? $person->defaultUnitId : null, null];
        }

        $found = $units->find($person->unit);
        $own = array_values(array_filter($found, $reach->includes(...)));

        return match (true) {
            count($own) === 1 => [$own[0], null],
            $found === [] => [null, new AccountNote(UploadNote::UnitUnknown, ['unit' => $person->unit])],
            $own === [] => [null, new AccountNote(UploadNote::UnitNotYours, ['unit' => $person->unit])],
            default => [null, new AccountNote(UploadNote::UnitAmbiguous, ['unit' => $person->unit])],
        };
    }

    /**
     * People change these two themselves in Kani, so a file only fills in what is empty. A bad one never stops the row.
     *
     * @return array{array<string, string>, list<AccountNote>}
     */
    private function contact(UploadedPerson $person, KnownAccounts $known, ?User $user): array
    {
        [$columns, $notes, $kept] = [[], [], []];
        $email = $this->columns->email($this->synced($person));
        $phone = $this->columns->phone($this->synced($person));

        if ($email === false) {
            $notes[] = new AccountNote(UploadNote::EmailUnusable, ['email' => (string) $person->email]);
        } elseif ($email !== null && $user?->email !== null) {
            $kept = mb_strtolower($user->email) === $email ? [] : ['email'];
        } elseif ($email !== null && $known->isTaken('email', $email, $user)) {
            $notes[] = new AccountNote(UploadNote::EmailTaken, ['email' => $email]);
        } elseif ($email !== null) {
            $columns['email'] = $email;
        }

        if ($phone === false) {
            $notes[] = new AccountNote(UploadNote::PhoneUnusable, ['phone' => (string) $person->phone]);
        } elseif ($phone !== null && $user?->phone !== null) {
            $kept = $user->phone === $phone ? $kept : [...$kept, 'phone'];
        } elseif ($phone !== null) {
            $columns['phone'] = $phone;
        }

        if ($kept !== []) {
            $notes[] = new AccountNote(UploadNote::ContactKept, ['fields' => implode(', ', $kept)]);
        }

        return [$columns, $notes];
    }

    /**
     * @param  array<string, string>  $params
     */
    private function refuse(UploadNote $code, array $params = [], ?int $userId = null): AccountDraft
    {
        return new AccountDraft(new AccountPlan(UploadAction::Error, $userId, notes: [new AccountNote($code, $params)]));
    }

    /**
     * @param  array<string, mixed>  $columns
     */
    private function fingerprint(UploadAction $action, ?int $userId, array $columns): string
    {
        return hash('xxh128', json_encode([$action->value, $userId, $columns], JSON_THROW_ON_ERROR));
    }

    /**
     * @return array<string, string>
     */
    private function owned(UploadedPerson $person): array
    {
        return $this->columns->owned($this->synced($person));
    }

    /**
     * The rules for cleaning are those of the student system. Only the columns are used, never the id.
     */
    private function synced(UploadedPerson $person): SyncedPerson
    {
        return new SyncedPerson(
            id: '',
            givenName: $person->givenName ?? '',
            fatherName: $person->fatherName,
            grandfatherName: $person->grandfatherName,
            familyName: $person->familyName,
            givenNameLatin: $person->givenNameLatin,
            fatherNameLatin: $person->fatherNameLatin,
            grandfatherNameLatin: $person->grandfatherNameLatin,
            familyNameLatin: $person->familyNameLatin,
            studentNumber: $person->studentNumber,
            staffNumber: $person->staffNumber,
            email: $person->email,
            phone: $person->phone,
        );
    }

    /**
     * @param  array<string, string>  $owned
     */
    private function username(UploadedPerson $person, array $owned): string
    {
        return $person->username === null ? $this->columns->username($owned) : $this->normalise->identifier($person->username);
    }

    /**
     * @return list<string> the same number as Excel may have changed it, in the one or the other direction
     */
    private function zeroVariants(string $number): array
    {
        if (preg_match('/^\d+$/D', $number) !== 1) {
            return [];
        }

        $bare = $this->withoutZeros($number);
        $variants = array_map(fn (int $zeros): string => str_repeat('0', $zeros).$bare, range(0, self::LOST_ZEROS));

        return array_values(array_filter($variants, fn (string $variant): bool => $variant !== $number));
    }

    private function withoutZeros(string $number): string
    {
        return preg_match('/^\d+$/D', $number) === 1 ? (string) preg_replace('/^0+(?=\d)/', '', $number) : $number;
    }
}
