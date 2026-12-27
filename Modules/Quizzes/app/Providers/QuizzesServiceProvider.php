<?php

declare(strict_types=1);

namespace Modules\Quizzes\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\Courses\Contracts\ActivityType;
use Modules\Courses\Contracts\ProvidesDeadlines;
use Modules\Courses\Contracts\ProvidesWaitingWork;
use Modules\Courses\Events\GroupMembersChanged;
use Modules\Questions\Contracts\UsesQuestions;
use Modules\Quizzes\Contracts\OwnClosingTimes;
use Modules\Quizzes\Jobs\RunDeleteOldPreviews;
use Modules\Quizzes\Jobs\RunFlushAnswers;
use Modules\Quizzes\Jobs\RunRecoverAttempts;
use Modules\Quizzes\Jobs\RunReleaseMarks;
use Modules\Quizzes\Jobs\RunSweepDeadlines;
use Modules\Quizzes\Listeners\RescheduleGroupMembers;
use Modules\Quizzes\ReadModels\ExtendedTimes;
use Modules\Quizzes\ReadModels\QuizDeadlines;
use Modules\Quizzes\ReadModels\QuizQuestionUses;
use Modules\Quizzes\ReadModels\WaitingAnswers;
use Modules\Quizzes\Services\QuizActivity;
use Modules\Quizzes\Services\QuizRecords;
use Modules\Users\Contracts\KeepsAccounts;

final class QuizzesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(OwnClosingTimes::class, ExtendedTimes::class);
        $this->app->tag(QuizDeadlines::class, ProvidesDeadlines::class);
        $this->app->tag(WaitingAnswers::class, ProvidesWaitingWork::class);
        $this->app->tag(QuizActivity::class, ActivityType::class);
        $this->app->tag(QuizQuestionUses::class, UsesQuestions::class);
        $this->app->tag(QuizRecords::class, KeepsAccounts::class);
    }

    public function boot(): void
    {
        Event::listen(GroupMembersChanged::class, RescheduleGroupMembers::class);
        $this->loadRoutesFrom(__DIR__.'/../../routes/exam.php');

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->job(new RunSweepDeadlines)->everyFiveSeconds()->onOneServer();
            $schedule->job(new RunFlushAnswers)->everyTenSeconds()->onOneServer();
            $schedule->job(new RunRecoverAttempts)->everyMinute()->onOneServer();
            $schedule->job(new RunReleaseMarks)->everyMinute()->onOneServer();
            $schedule->job(new RunDeleteOldPreviews)->daily()->onOneServer();
        });
    }
}
