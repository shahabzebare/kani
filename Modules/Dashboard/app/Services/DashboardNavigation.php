<?php

declare(strict_types=1);

namespace Modules\Dashboard\Services;

use Illuminate\Http\Request;
use Modules\Core\Contracts\ProvidesNavigation;
use Modules\Core\Data\NavigationData;
use Modules\Core\Data\NavItemData;

final readonly class DashboardNavigation implements ProvidesNavigation
{
    public function navigation(Request $request): NavigationData
    {
        return $request->user() === null ? new NavigationData : new NavigationData(primary: [
            new NavItemData('deadlines', __('dashboard.deadlines.title'), route('deadlines', [], false), 'calendar'),
        ]);
    }
}
