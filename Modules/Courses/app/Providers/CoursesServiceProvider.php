<?php

declare(strict_types=1);

namespace Modules\Courses\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;
use Modules\Core\Contracts\ProvidesNavigation;
use Modules\Core\Contracts\ProvidesSearchResults;
use Modules\Courses\Activities\FileActivity;
use Modules\Courses\Activities\LinkActivity;
use Modules\Courses\Activities\PageActivity;
use Modules\Courses\Activities\VideoActivity;
use Modules\Courses\Contracts\ActivityType;
use Modules\Courses\Contracts\ContentFiles;
use Modules\Courses\Contracts\CourseAccess;
use Modules\Courses\Contracts\CourseContents;
use Modules\Courses\Contracts\CourseGroups;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Courses\Contracts\CourseMembers;
use Modules\Courses\Contracts\OwnCourses;
use Modules\Courses\Contracts\ProvidesCourseTabs;
use Modules\Courses\Contracts\SyncsCourses;
use Modules\Courses\Jobs\RunEmptyOldBins;
use Modules\Courses\Services\CourseAccounts;
use Modules\Courses\Services\CourseNeedsUnit;
use Modules\Courses\Services\CourseRecords;
use Modules\Courses\Services\CourseSearch;
use Modules\Courses\Services\CoursesNavigation;
use Modules\Courses\Services\CourseTabs;
use Modules\Courses\Services\CurrentCourses;
use Modules\Courses\Services\EloquentCourseAccess;
use Modules\Courses\Services\EloquentCourseContents;
use Modules\Courses\Services\EloquentCourseGroups;
use Modules\Courses\Services\EloquentCourseMembers;
use Modules\Courses\Services\LinkedContentFiles;
use Modules\Courses\Services\StudentSystemCourses;
use Modules\Courses\Services\TabbedCourseHeader;
use Modules\Files\Contracts\GrantsFileAccess;
use Modules\Users\Contracts\KeepsAccounts;
use Modules\Users\Contracts\KeepsOrgUnitsActive;
use Modules\Users\Contracts\ProvidesAccountGroups;

final class CoursesServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        ContentFiles::class => LinkedContentFiles::class,
        CourseAccess::class => EloquentCourseAccess::class,
        CourseContents::class => EloquentCourseContents::class,
        CourseGroups::class => EloquentCourseGroups::class,
        CourseHeader::class => TabbedCourseHeader::class,
        CourseMembers::class => EloquentCourseMembers::class,
        OwnCourses::class => CurrentCourses::class,
        SyncsCourses::class => StudentSystemCourses::class,
    ];

    public function register(): void
    {
        $this->app->tag([PageActivity::class, FileActivity::class, LinkActivity::class, VideoActivity::class], ActivityType::class);
        $this->app->tag(CourseTabs::class, ProvidesCourseTabs::class);
        $this->app->tag(CoursesNavigation::class, ProvidesNavigation::class);
        $this->app->tag(CourseSearch::class, ProvidesSearchResults::class);
        $this->app->tag(LinkedContentFiles::class, GrantsFileAccess::class);
        $this->app->tag(CourseNeedsUnit::class, KeepsOrgUnitsActive::class);
        $this->app->tag(CourseRecords::class, KeepsAccounts::class);
        $this->app->tag(CourseAccounts::class, ProvidesAccountGroups::class);
    }

    public function boot(): void
    {
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->job(new RunEmptyOldBins)->daily()->onOneServer();
        });
    }
}
