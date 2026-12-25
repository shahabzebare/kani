<?php

declare(strict_types=1);

namespace Modules\Sis\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\Core\Contracts\ProvidesAttention;
use Modules\Core\Contracts\ProvidesNavigation;
use Modules\Sis\Connectors\SampleStudentSystem;
use Modules\Sis\Contracts\StudentSystem;
use Modules\Sis\Jobs\RunCleanUpSync;
use Modules\Sis\Jobs\RunDeleteOldUploads;
use Modules\Sis\Jobs\StartNightlySync;
use Modules\Sis\Listeners\ForgetErasedPerson;
use Modules\Sis\Services\SisNavigation;
use Modules\Sis\Services\SyncAttention;
use Modules\Sis\Services\UploadedAccountGroup;
use Modules\Users\Contracts\ProvidesAccountGroups;
use Modules\Users\Events\AccountAnonymised;
use Modules\Users\Events\AccountDeleted;

final class SisServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag(SyncAttention::class, ProvidesAttention::class);
        $this->app->tag(SisNavigation::class, ProvidesNavigation::class);
        $this->app->tag(UploadedAccountGroup::class, ProvidesAccountGroups::class);

        // The connectors for real student systems are tagged here, once their interfaces are known.
        if (config()->integer('sis.sample_students') > 0) {
            $this->app->tag(SampleStudentSystem::class, StudentSystem::class);
        }
    }

    public function boot(): void
    {
        Event::listen([AccountAnonymised::class, AccountDeleted::class], ForgetErasedPerson::class);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->job(new StartNightlySync)
                ->dailyAt(config()->string('sis.nightly_at'))
                ->timezone(config()->string('kani.time_zone'))
                ->onOneServer();
            $schedule->job(new RunCleanUpSync)->hourly()->onOneServer();
            $schedule->job(new RunDeleteOldUploads)->hourly()->onOneServer();
        });
    }
}
