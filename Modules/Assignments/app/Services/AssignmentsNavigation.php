<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Illuminate\Http\Request;
use Modules\Core\Contracts\ProvidesNavigation;
use Modules\Core\Data\NavigationData;
use Modules\Core\Data\NavItemData;
use Modules\Core\Data\NavSectionData;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

final readonly class AssignmentsNavigation implements ProvidesNavigation
{
    public function __construct(private CurrentUser $user) {}

    public function navigation(Request $request): NavigationData
    {
        if ($request->user() === null || $this->user->reach(Ability::EditCourseSettings)->isNowhere()) {
            return new NavigationData;
        }

        return new NavigationData(sections: [new NavSectionData('admin', __('courses.nav.admin'), [
            new NavItemData('assignments.late', __('assignments.late.title'), route('late-rules.index', [], false), 'clock'),
        ])]);
    }
}
