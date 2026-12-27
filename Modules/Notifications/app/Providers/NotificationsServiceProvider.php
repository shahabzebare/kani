<?php

declare(strict_types=1);

namespace Modules\Notifications\Providers;

use GuzzleHttp\Client;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Database\Events\NoPendingMigrations;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\Assignments\Events\DeadlineReminderDue;
use Modules\Assignments\Events\DueDateMovedEarlier;
use Modules\Assignments\Events\ExtensionGranted;
use Modules\Assignments\Events\GradesReleased;
use Modules\Assignments\Events\WorkReturned;
use Modules\Assignments\Events\WorkSubmitted;
use Modules\Core\Contracts\ProvidesAttention;
use Modules\Core\Contracts\ProvidesNavigation;
use Modules\Core\Contracts\SharesPageProps;
use Modules\Courses\Events\CourseMembersAdded;
use Modules\Grades\Events\MarksReleased;
use Modules\Notifications\Channels\PushSender;
use Modules\Notifications\Channels\WahaGateway;
use Modules\Notifications\Channels\WhatsAppGateway;
use Modules\Notifications\Console\PushKeysCommand;
use Modules\Notifications\Contracts\Notifier;
use Modules\Notifications\Contracts\ProvidesNotificationTypes;
use Modules\Notifications\Jobs\RunCheckWhatsApp;
use Modules\Notifications\Jobs\RunPruneNotifications;
use Modules\Notifications\Jobs\RunQueueSummaries;
use Modules\Notifications\Jobs\RunReleaseDeliveries;
use Modules\Notifications\Listeners\AccountNotices;
use Modules\Notifications\Listeners\AssignmentNotices;
use Modules\Notifications\Listeners\CourseNotices;
use Modules\Notifications\Listeners\QuizNotices;
use Modules\Notifications\Listeners\SyncTypesAfterMigrating;
use Modules\Notifications\Services\NotificationLinks;
use Modules\Notifications\Services\OwnNotifications;
use Modules\Notifications\Services\QueuedNotifier;
use Modules\Notifications\Services\SendingAttention;
use Modules\Quizzes\Events\AttemptSubmitted;
use Modules\Quizzes\Events\QuizRegraded;
use Modules\Quizzes\Events\QuizRescheduled;
use Modules\Quizzes\Events\StudentTimesChanged;
use Modules\Users\Events\AccountAnonymised;
use Modules\Users\Events\PasswordChanged;
use Psr\Http\Client\ClientInterface;

final class NotificationsServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        Notifier::class => QueuedNotifier::class,
        WhatsAppGateway::class => WahaGateway::class,
    ];

    public function register(): void
    {
        $this->app->tag(SendingAttention::class, ProvidesAttention::class);
        $this->app->tag(OwnNotifications::class, ProvidesNotificationTypes::class);
        $this->app->tag(NotificationLinks::class, [ProvidesNavigation::class, SharesPageProps::class]);

        $this->app->when(PushSender::class)->needs(ClientInterface::class)
            ->give(fn (): Client => new Client(['connect_timeout' => 5, 'timeout' => 15, 'allow_redirects' => false]));
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'notifications');
        $this->commands([PushKeysCommand::class]);

        Event::listen([MigrationsEnded::class, NoPendingMigrations::class], SyncTypesAfterMigrating::class);
        Event::listen(PasswordChanged::class, [AccountNotices::class, 'passwordChanged']);
        Event::listen(AccountAnonymised::class, [AccountNotices::class, 'anonymised']);
        Event::listen(CourseMembersAdded::class, [CourseNotices::class, 'membersAdded']);
        Event::listen(MarksReleased::class, [CourseNotices::class, 'marksReleased']);
        Event::listen(GradesReleased::class, [AssignmentNotices::class, 'graded']);
        Event::listen(WorkReturned::class, [AssignmentNotices::class, 'returned']);
        Event::listen(WorkSubmitted::class, [AssignmentNotices::class, 'submitted']);
        Event::listen(DeadlineReminderDue::class, [AssignmentNotices::class, 'reminder']);
        Event::listen(DueDateMovedEarlier::class, [AssignmentNotices::class, 'earlier']);
        Event::listen(ExtensionGranted::class, [AssignmentNotices::class, 'extended']);
        Event::listen(AttemptSubmitted::class, [QuizNotices::class, 'submitted']);
        Event::listen(QuizRescheduled::class, [QuizNotices::class, 'rescheduled']);
        Event::listen(QuizRegraded::class, [QuizNotices::class, 'regraded']);
        Event::listen(StudentTimesChanged::class, [QuizNotices::class, 'ownTimes']);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->job(new RunReleaseDeliveries)->everyMinute()->onOneServer();
            $schedule->job(new RunCheckWhatsApp)->everyMinute()->onOneServer();
            $schedule->job(new RunQueueSummaries)->hourlyAt(5)->onOneServer();
            $schedule->job(new RunPruneNotifications)->dailyAt('02:30')->onOneServer();
        });
    }
}
