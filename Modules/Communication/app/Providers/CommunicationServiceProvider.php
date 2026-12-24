<?php

declare(strict_types=1);

namespace Modules\Communication\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;
use Modules\Communication\Activities\DiscussionActivity;
use Modules\Communication\Contracts\LatestAnnouncements;
use Modules\Communication\Jobs\DeliverNews;
use Modules\Communication\Services\AnnouncementFeed;
use Modules\Communication\Services\AnnouncementFiles;
use Modules\Communication\Services\CommunicationNavigation;
use Modules\Communication\Services\CommunicationNotifications;
use Modules\Communication\Services\CommunicationRecords;
use Modules\Communication\Services\CommunicationTabs;
use Modules\Communication\Services\CourseAnnouncements;
use Modules\Communication\Services\PostFiles;
use Modules\Core\Contracts\ProvidesNavigation;
use Modules\Courses\Contracts\ActivityType;
use Modules\Courses\Contracts\ProvidesCourseNotices;
use Modules\Courses\Contracts\ProvidesCourseTabs;
use Modules\Files\Contracts\GrantsFileAccess;
use Modules\Notifications\Contracts\ProvidesNotificationTypes;
use Modules\Users\Contracts\KeepsAccounts;

final class CommunicationServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        LatestAnnouncements::class => AnnouncementFeed::class,
    ];

    public function register(): void
    {
        $this->app->tag(DiscussionActivity::class, ActivityType::class);
        $this->app->tag(CommunicationTabs::class, ProvidesCourseTabs::class);
        $this->app->tag(CourseAnnouncements::class, ProvidesCourseNotices::class);
        $this->app->tag(CommunicationNavigation::class, ProvidesNavigation::class);
        $this->app->tag([AnnouncementFiles::class, PostFiles::class], GrantsFileAccess::class);
        $this->app->tag(CommunicationNotifications::class, ProvidesNotificationTypes::class);
        $this->app->tag(CommunicationRecords::class, KeepsAccounts::class);
    }

    public function boot(): void
    {
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->job(new DeliverNews)->everyMinute()->onOneServer();
        });
    }
}
