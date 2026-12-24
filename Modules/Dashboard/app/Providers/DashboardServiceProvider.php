<?php

declare(strict_types=1);

namespace Modules\Dashboard\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Core\Contracts\ProvidesNavigation;
use Modules\Core\Contracts\ShowsHome;
use Modules\Dashboard\Services\DashboardNavigation;
use Modules\Dashboard\Services\HomePage;

final class DashboardServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        ShowsHome::class => HomePage::class,
    ];

    public function register(): void
    {
        $this->app->tag(DashboardNavigation::class, ProvidesNavigation::class);
    }
}
