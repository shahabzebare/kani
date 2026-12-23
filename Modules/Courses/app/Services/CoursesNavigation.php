<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Illuminate\Http\Request;
use Modules\Core\Contracts\ProvidesNavigation;
use Modules\Core\Data\NavigationData;
use Modules\Core\Data\NavItemData;
use Modules\Core\Data\NavSectionData;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

final readonly class CoursesNavigation implements ProvidesNavigation
{
    public function __construct(private CurrentUser $user) {}

    public function navigation(Request $request): NavigationData
    {
        if ($request->user() === null) {
            return new NavigationData;
        }

        $admin = [];

        if (! $this->user->reach(Ability::ViewCourses)->isNowhere()) {
            $admin[] = new NavItemData('courses.all', __('courses.all.title'), route('courses.all', [], false), 'courses');
        }

        if ($this->user->can(Ability::CreateCourses)) {
            $admin[] = new NavItemData('courses.terms', __('courses.terms.title'), route('terms.index', [], false), 'calendar');
        }

        return new NavigationData(
            primary: [new NavItemData('courses', __('courses.mine.title'), route('courses.index', [], false), 'courses')],
            sections: $admin === [] ? [] : [new NavSectionData('admin', __('courses.nav.admin'), $admin)],
        );
    }
}
