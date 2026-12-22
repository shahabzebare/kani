<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Modules\Core\Actions\BuildNavigation;
use Modules\Core\Contracts\ProvidesNavigation;
use Modules\Core\Data\NavigationData;
use Modules\Core\Data\NavItemData;
use Modules\Core\Data\NavSectionData;

function navigationFrom(NavigationData $navigation): ProvidesNavigation
{
    return new readonly class($navigation) implements ProvidesNavigation
    {
        public function __construct(private NavigationData $navigation) {}

        public function navigation(Request $request): NavigationData
        {
            return $this->navigation;
        }
    };
}

it('merges the navigation of all modules', function (): void {
    $dashboard = new NavItemData('dashboard', 'Dashboard', '/dashboard', 'home');
    $users = new NavItemData('users', 'Users', '/users', 'users');
    $settings = new NavItemData('settings', 'Settings', '/settings', 'gear', badge: 2);

    app()->bind('first', fn (): ProvidesNavigation => navigationFrom(new NavigationData([$dashboard], [new NavSectionData('admin', 'Administration', [$users])])));
    app()->bind('second', fn (): ProvidesNavigation => navigationFrom(new NavigationData([], [new NavSectionData('admin', 'Administration', [$settings])])));
    app()->tag(['first', 'second'], ProvidesNavigation::class);

    $navigation = resolve(BuildNavigation::class)->handle(new Request);

    expect($navigation->primary)->toBe([$dashboard])
        ->and($navigation->sections)->toHaveCount(1)
        ->and($navigation->sections[0]->items)->toBe([$users, $settings]);
});
