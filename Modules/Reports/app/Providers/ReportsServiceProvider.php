<?php

declare(strict_types=1);

namespace Modules\Reports\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Core\Contracts\ProvidesNavigation;
use Modules\Courses\Contracts\ProvidesCourseTabs;
use Modules\Reports\Services\CourseReportsTab;
use Modules\Reports\Services\ReportsNavigation;

final class ReportsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag(CourseReportsTab::class, ProvidesCourseTabs::class);
        $this->app->tag(ReportsNavigation::class, ProvidesNavigation::class);
    }
}
