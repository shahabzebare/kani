<?php

declare(strict_types=1);

namespace Modules\Users\Http\Controllers\Admin;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Users\Actions\AssignStaffRole;
use Modules\Users\Actions\RemoveStaffRole;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Data\HeldRoleData;
use Modules\Users\Data\StaffRoleFormData;
use Modules\Users\Enums\Ability;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Models\StaffRoleAssignment;
use Modules\Users\Services\PresentAccounts;

final readonly class StaffRoleController
{
    private const int PER_PAGE = 50;

    public function __construct(private CurrentUser $me) {}

    /**
     * Who holds a role, and what each role allows.
     */
    public function index(Request $request, PresentAccounts $present): Response
    {
        $reach = $this->me->reach(Ability::AssignStaffRoles);
        throw_if($reach->isNowhere(), AuthorizationException::class);

        $page = max(1, $request->integer('page', 1));
        $held = StaffRoleAssignment::query()->visibleWithin($reach);
        $total = $held->count();
        $holders = $held->with(['user', 'assigner'])->orderByRank()->forPage($page, self::PER_PAGE)->get();

        return Inertia::render('Users::Admin/Roles', [
            'holders' => $holders->map(fn (StaffRoleAssignment $row): HeldRoleData => $present->role($row, withPerson: true)),
            'total' => $total,
            'perPage' => self::PER_PAGE,
            'page' => $page,
            'roles' => StaffRole::cases(),
            'abilities' => array_map(fn (Ability $ability): array => [
                'ability' => $ability,
                'roles' => array_values(array_filter(StaffRole::cases(), fn (StaffRole $role): bool => $role->allows($ability))),
            ], $this->staffAbilities()),
        ]);
    }

    public function store(int $user, StaffRoleFormData $data, AssignStaffRole $assignRole): RedirectResponse
    {
        $assignRole->handle($user, $data);

        Inertia::flash('toast', __('users.role_assigned'));

        return to_route('admin.users.show', $user);
    }

    public function destroy(int $assignment, RemoveStaffRole $removeRole): RedirectResponse
    {
        $removeRole->handle($assignment);

        Inertia::flash('toast', __('users.role_removed'));

        return back();
    }

    /**
     * @return list<Ability>
     */
    private function staffAbilities(): array
    {
        return array_values(array_filter(Ability::cases(), fn (Ability $ability): bool => ! $ability->isParticipation()));
    }
}
