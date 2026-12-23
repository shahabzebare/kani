<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\AccountAction;
use Modules\Users\Events\AccountAnonymised;
use Modules\Users\Models\AccountToken;
use Modules\Users\Models\PasswordHistory;
use Modules\Users\Models\StaffRoleAssignment;
use Modules\Users\Queries\UserQuery;
use Modules\Users\Services\AccountLocker;
use Modules\Users\Services\BuildSearchText;
use Modules\Users\Services\RoleStore;

/**
 * Removes who a former member was and keeps their grades and work. It can't be undone.
 */
final readonly class AnonymiseAccount
{
    public function __construct(
        private CurrentUser $me,
        private AccountLocker $accounts,
        private BuildSearchText $searchText,
        private RoleStore $roles,
    ) {}

    public function handle(int $userId): void
    {
        DB::transaction(function () use ($userId): void {
            $user = $this->accounts->lock($userId, AccountAction::Anonymise);

            $user->fill([
                ...array_fill_keys(UserQuery::NAME_COLUMNS, null),
                'given_name' => "Former user {$user->id}",
                'username' => "former-{$user->id}",
                'password' => null,
                'email' => null,
                'email_verified_at' => null,
                'phone' => null,
                'phone_verified_at' => null,
                'photo_path' => null,
                'sis_person_id' => null,
                'sis_hash' => null,
                'locale' => null,
                'timezone' => null,
                'preferences' => [],
                'status_reason' => null,
                'last_login_ip' => null,
                'anonymised_at' => now(),
            ]);

            if (! config()->boolean('kani.accounts.keep_numbers_on_anonymise')) {
                $user->fill(['student_number' => null, 'staff_number' => null]);
            }

            $user->fill(['name_search' => $this->searchText->of($user)])->save();

            AccountToken::query()->where('user_id', $user->id)->delete();
            PasswordHistory::query()->where('user_id', $user->id)->delete();
            StaffRoleAssignment::query()->heldBy($user->id)->delete();
            $this->roles->forget($user->id);

            event(new AccountAnonymised($user->id, $this->me->id()));
        });
    }
}
