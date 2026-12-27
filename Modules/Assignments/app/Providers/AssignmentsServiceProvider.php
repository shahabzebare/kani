<?php

declare(strict_types=1);

namespace Modules\Assignments\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\Assignments\Activities\AssignmentActivity;
use Modules\Assignments\Contracts\OwnDueDates;
use Modules\Assignments\Jobs\RunSendDeadlineReminders;
use Modules\Assignments\Listeners\UpdatePenaltiesOfGroup;
use Modules\Assignments\ReadModels\AssignmentDeadlines;
use Modules\Assignments\ReadModels\ExtendedDates;
use Modules\Assignments\ReadModels\WaitingSubmissions;
use Modules\Assignments\Services\AssignmentRecords;
use Modules\Assignments\Services\AssignmentsNavigation;
use Modules\Assignments\Services\AssignmentTabs;
use Modules\Assignments\Services\FeedbackFiles;
use Modules\Assignments\Services\SubmissionFiles;
use Modules\Core\Contracts\ProvidesNavigation;
use Modules\Courses\Contracts\ActivityType;
use Modules\Courses\Contracts\ProvidesCourseTabs;
use Modules\Courses\Contracts\ProvidesDeadlines;
use Modules\Courses\Contracts\ProvidesWaitingWork;
use Modules\Courses\Events\GroupMembersChanged;
use Modules\Files\Contracts\GrantsFileAccess;
use Modules\Users\Contracts\KeepsAccounts;

final class AssignmentsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(OwnDueDates::class, ExtendedDates::class);
        $this->app->tag(AssignmentDeadlines::class, ProvidesDeadlines::class);
        $this->app->tag(WaitingSubmissions::class, ProvidesWaitingWork::class);
        $this->app->tag(AssignmentActivity::class, ActivityType::class);
        $this->app->tag([SubmissionFiles::class, FeedbackFiles::class], GrantsFileAccess::class);
        $this->app->tag(AssignmentTabs::class, ProvidesCourseTabs::class);
        $this->app->tag(AssignmentsNavigation::class, ProvidesNavigation::class);
        $this->app->tag(AssignmentRecords::class, KeepsAccounts::class);
    }

    public function boot(): void
    {
        Event::listen(GroupMembersChanged::class, UpdatePenaltiesOfGroup::class);
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->job(new RunSendDeadlineReminders)->everyFifteenMinutes()->onOneServer();
        });
    }
}
