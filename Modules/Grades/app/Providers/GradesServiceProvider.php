<?php

declare(strict_types=1);

namespace Modules\Grades\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\Core\Contracts\ProvidesNavigation;
use Modules\Courses\Contracts\ProvidesCourseTabs;
use Modules\Courses\Events\CourseMembersAdded;
use Modules\Courses\Events\RecycleBinChanged;
use Modules\Grades\Console\VerifyHistoryCommand;
use Modules\Grades\Contracts\ActivityColumns;
use Modules\Grades\Contracts\ActivityMarks;
use Modules\Grades\Contracts\ClassMarks;
use Modules\Grades\Jobs\RunDueChanges;
use Modules\Grades\Jobs\RunSealHistory;
use Modules\Grades\Listeners\QueueTotals;
use Modules\Grades\Services\EloquentActivityColumns;
use Modules\Grades\Services\EloquentActivityMarks;
use Modules\Grades\Services\EloquentClassMarks;
use Modules\Grades\Services\GradeRecords;
use Modules\Grades\Services\GradesNavigation;
use Modules\Grades\Services\GradesTab;
use Modules\Users\Contracts\KeepsAccounts;

final class GradesServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        ActivityColumns::class => EloquentActivityColumns::class,
        ActivityMarks::class => EloquentActivityMarks::class,
        ClassMarks::class => EloquentClassMarks::class,
    ];

    public function register(): void
    {
        $this->app->tag(GradesTab::class, ProvidesCourseTabs::class);
        $this->app->tag(GradesNavigation::class, ProvidesNavigation::class);
        $this->app->tag(GradeRecords::class, KeepsAccounts::class);
    }

    public function boot(): void
    {
        Event::listen([CourseMembersAdded::class, RecycleBinChanged::class], QueueTotals::class);
        $this->commands([VerifyHistoryCommand::class]);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->job(new RunDueChanges)->everyMinute()->onOneServer();
            $schedule->job(new RunSealHistory)->dailyAt('01:30')->onOneServer();
            $schedule->command('grades:verify-history')->weekly()->onOneServer();
        });
    }
}
