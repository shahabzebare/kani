<?php

declare(strict_types=1);

namespace Modules\Files\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Modules\Files\Contracts\FileLibrary;
use Modules\Files\Jobs\RunDeleteExpiredUploads;
use Modules\Files\Jobs\RunDeleteUnusedBlobs;
use Modules\Files\Services\EloquentFileLibrary;
use Modules\Users\Contracts\CurrentUser;

final class FilesServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        FileLibrary::class => EloquentFileLibrary::class,
    ];

    public function boot(): void
    {
        RateLimiter::for('uploads', fn (Request $request): Limit => Limit::perMinutes(10, config()->integer('files.uploads_per_ten_minutes'))
            ->by((string) resolve(CurrentUser::class)->id()));

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->job(new RunDeleteExpiredUploads)->hourly()->onOneServer();
            $schedule->job(new RunDeleteUnusedBlobs)->daily()->onOneServer();
        });
    }
}
