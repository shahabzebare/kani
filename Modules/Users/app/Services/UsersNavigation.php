<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Illuminate\Http\Request;
use Modules\Core\Contracts\ProvidesNavigation;
use Modules\Core\Data\NavigationData;
use Modules\Core\Data\NavItemData;
use Modules\Core\Data\NavSectionData;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;
use Modules\Users\Models\User;

final readonly class UsersNavigation implements ProvidesNavigation
{
    public function __construct(private CurrentUser $me) {}

    public function navigation(Request $request): NavigationData
    {
        if (! $request->user() instanceof User) {
            return new NavigationData;
        }

        $items = [];

        if (! $this->me->reach(Ability::ViewUsers)->isNowhere()) {
            $items[] = new NavItemData('users', __('users.nav.users'), route('admin.users.index', absolute: false), 'users');
        }

        if (! $this->me->reach(Ability::AssignStaffRoles)->isNowhere()) {
            $items[] = new NavItemData('roles', __('users.nav.roles'), route('admin.roles.index', absolute: false), 'key');
        }

        if ($this->me->can(Ability::ManageOrgUnits)) {
            $items[] = new NavItemData('units', __('users.nav.units'), route('admin.units.index', absolute: false), 'building');
        }

        return new NavigationData(sections: $items === [] ? [] : [new NavSectionData('admin', __('users.nav.admin'), $items)]);
    }
}
