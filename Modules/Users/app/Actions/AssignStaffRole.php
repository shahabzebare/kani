<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Data\StaffRoleFormData;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Events\StaffRoleAssigned;
use Modules\Users\Models\StaffRoleAssignment;
use Modules\Users\Models\User;
use Modules\Users\Services\AccountRules;
use Modules\Users\Services\RoleStore;
use Modules\Users\Services\StaffRoleRules;

final readonly class AssignStaffRole
{
    public function __construct(
        private CurrentUser $me,
        private AccountRules $accountRules,
        private StaffRoleRules $rules,
        private RoleStore $roles,
    ) {}

    public function handle(int $userId, StaffRoleFormData $data): void
    {
        $this->rules->authorize($data->role, $data->orgUnitId);

        DB::transaction(function () use ($userId, $data): void {
            $user = User::query()->lockForUpdate()->findOrFail($userId);
            $this->accountRules->authorizeView($user);

            if (! in_array($user->status, [AccountStatus::Active, AccountStatus::Pending], true)) {
                throw ValidationException::withMessages(['role' => __('users.role_needs_active')]);
            }

            $added = StaffRoleAssignment::query()->insertOrIgnore([
                'user_id' => $user->id,
                'role' => $data->role->value,
                'org_unit_id' => $data->orgUnitId,
                'assigned_by' => $this->me->id(),
            ]);

            throw_if($added === 0, ValidationException::withMessages(['role' => __('users.role_held')]));

            $this->roles->forget($user->id);

            event(new StaffRoleAssigned($user->id, $data->role, $data->orgUnitId, $this->me->id()));
        });
    }
}
