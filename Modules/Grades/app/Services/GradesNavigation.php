<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Illuminate\Http\Request;
use Modules\Core\Contracts\ProvidesNavigation;
use Modules\Core\Data\NavigationData;
use Modules\Core\Data\NavItemData;

final readonly class GradesNavigation implements ProvidesNavigation
{
    public function navigation(Request $request): NavigationData
    {
        return new NavigationData(primary: $request->user() === null ? [] : [
            new NavItemData('grades', __('grades.mine.title'), route('grades.index', [], false), 'grades'),
        ]);
    }
}
