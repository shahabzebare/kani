<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Users\Data\AccountNote;
use Modules\Users\Data\AccountPlan;
use Modules\Users\Data\UploadedPerson;
use Modules\Users\Enums\AccountSource;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Enums\UploadAction;
use Modules\Users\Enums\UploadNote;
use Modules\Users\Events\AccountCreated;
use Modules\Users\Events\AccountUpdated;
use Modules\Users\Models\User;
use Modules\Users\Queries\UserQuery;
use Modules\Users\Services\AccountDraft;
use Modules\Users\Services\BuildSearchText;
use Modules\Users\Services\DraftAccounts;

/**
 * Creates and updates the accounts of one group of people from an uploaded file. See UploadsAccounts.
 */
final readonly class SaveUploadedAccounts
{
    /** Every new account gets a value for each of these, because they are written in one statement. */
    private const array COLUMNS = [...UserQuery::NAME_COLUMNS, 'username', 'student_number', 'staff_number', 'email', 'phone', 'home_org_unit_id'];

    public function __construct(
        private DraftAccounts $drafts,
        private BuildSearchText $searchText,
    ) {}

    /**
     * @param  list<UploadedPerson>  $people
     * @param  list<string>  $seen
     * @return list<AccountPlan>
     */
    public function handle(array $people, array $seen, int $staffId): array
    {
        return DB::transaction(function () use ($people, $seen, $staffId): array {
            $drafts = $this->drafts->of($people, $staffId, locks: true);
            $results = [];
            $new = [];

            foreach ($drafts as $index => $draft) {
                $isAsSeen = $draft->plan->fingerprint === $seen[$index];
                $results[$index] = $isAsSeen ? $draft->plan : $this->changed();

                if ($isAsSeen && $draft->plan->action === UploadAction::Create) {
                    $new[$index] = $draft;
                } elseif ($isAsSeen && $draft->plan->action === UploadAction::Update) {
                    $this->update($draft, $staffId);
                }
            }

            $ids = $this->create($new, $staffId);

            foreach ($new as $index => $draft) {
                $id = $ids[$draft->columns['username']] ?? null;
                $results[$index] = $id === null
                    ? $this->changed()
                    : new AccountPlan(UploadAction::Create, $id, notes: $draft->plan->notes, fingerprint: $draft->plan->fingerprint);
            }

            return array_values($results);
        });
    }

    /**
     * @param  array<int, AccountDraft>  $drafts
     * @return array<array-key, int> the new ids by username
     */
    private function create(array $drafts, int $staffId): array
    {
        if ($drafts === []) {
            return [];
        }

        $rows = array_map(fn (AccountDraft $draft): array => [
            ...array_fill_keys(self::COLUMNS, null),
            ...$draft->columns,
            'name_search' => $this->searchText->from($draft->columns),
            'status' => AccountStatus::Pending->value,
            'managed_by' => AccountSource::Csv->value,
            'created_by' => $staffId,
            'created_at' => now(),
            'updated_at' => now(),
        ], array_values($drafts));
        $ids = [];

        // Somebody may have made the same account a moment ago. The database then leaves out that one only.
        foreach (User::query()->toBase()->insertOrIgnoreReturning($rows, ['id', 'username']) as $row) {
            if (is_object($row) && isset($row->id, $row->username) && is_int($row->id) && is_string($row->username)) {
                $ids[$row->username] = $row->id;
                event(new AccountCreated($row->id, $staffId));
            }
        }

        return $ids;
    }

    private function update(AccountDraft $draft, int $staffId): void
    {
        $user = $draft->user;

        if ($user instanceof User) {
            $user->fill($draft->columns);
            $user->fill(['name_search' => $this->searchText->of($user)])->save();

            event(new AccountUpdated($user->id, $staffId, $draft->plan->changes));
        }
    }

    private function changed(): AccountPlan
    {
        return new AccountPlan(UploadAction::Error, notes: [new AccountNote(UploadNote::ChangedSince)]);
    }
}
