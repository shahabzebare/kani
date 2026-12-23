<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Events\StaffRoleRemoved;
use Modules\Users\Models\StaffRoleAssignment;
use Modules\Users\Services\RoleStore;
use Modules\Users\Services\StaffRoleRules;

/**
 * Takes a role away from the person's next request on.
 */
final readonly class RemoveStaffRole
{
    public function __construct(
        private CurrentUser $me,
        private StaffRoleRules $rules,
        private RoleStore $roles,
    ) {}

    /**
     * @return int the id of the person who held it
     */
    public function handle(int $assignmentId): int
    {
        return DB::transaction(function () use ($assignmentId): int {
            $held = StaffRoleAssignment::query()->findOrFail($assignmentId);
            $this->rules->authorize($held->role, $held->org_unit_id);

            throw_if($held->source === 'sis', ValidationException::withMessages(['role' => __('users.role_from_sis')]));

            // Only site admins get here for this role. So as long as nobody can remove their own, one is always left.
            // The lock makes two admins who remove each other take turns.
            if ($held->role === StaffRole::SiteAdmin) {
                $admins = StaffRoleAssignment::query()->where('role', StaffRole::SiteAdmin)->orderBy('id')->lockForUpdate()->pluck('user_id');

                throw_if(
                    $held->user_id === $this->me->id() || $admins->doesntContain($this->me->id()),
                    ValidationException::withMessages(['role' => __('users.role_own_admin')]),
                );
            }

            $held->delete();
            $this->roles->forget($held->user_id);

            event(new StaffRoleRemoved($held->user_id, $held->role, $held->org_unit_id, $this->me->id()));

            return $held->user_id;
        });
    }
}
