<?php

declare(strict_types=1);

namespace Modules\Core\Services;

use Illuminate\Http\Request;
use Modules\Core\Contracts\ProvidesNavigation;
use Modules\Core\Data\NavigationData;
use Modules\Core\Data\NavItemData;

final readonly class HomeNavigation implements ProvidesNavigation
{
    public function navigation(Request $request): NavigationData
    {
        return $request->user() === null ? new NavigationData : new NavigationData(primary: [
            new NavItemData('home', __('home.title'), route('home', [], false), 'home'),
        ]);
    }
}
