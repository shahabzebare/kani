<?php

declare(strict_types=1);

namespace Modules\Reports\Services;

use Illuminate\Http\Request;
use Modules\Core\Contracts\ProvidesNavigation;
use Modules\Core\Data\NavigationData;
use Modules\Core\Data\NavItemData;
use Modules\Core\Data\NavSectionData;

final readonly class ReportsNavigation implements ProvidesNavigation
{
    public function __construct(private UnitReports $reports) {}

    public function navigation(Request $request): NavigationData
    {
        return $request->user() === null || $this->reports->links() === [] ? new NavigationData : new NavigationData(sections: [
            new NavSectionData('admin', __('reports.nav.admin'), [
                new NavItemData('reports', __('reports.title'), route('admin.reports', absolute: false), 'table'),
            ]),
        ]);
    }
}
