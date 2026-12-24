<?php

declare(strict_types=1);

namespace Modules\Communication\Services;

use Illuminate\Http\Request;
use Modules\Core\Contracts\ProvidesNavigation;
use Modules\Core\Data\NavigationData;
use Modules\Core\Data\NavItemData;

final readonly class CommunicationNavigation implements ProvidesNavigation
{
    public function navigation(Request $request): NavigationData
    {
        return $request->user() === null ? new NavigationData : new NavigationData(primary: [
            new NavItemData('announcements', __('announcements.title'), route('announcements.index', [], false), 'megaphone'),
        ]);
    }
}
