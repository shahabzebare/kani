<?php

declare(strict_types=1);

namespace Modules\Sis\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Validation\ValidationException;
use Modules\Sis\Actions\StartSync;
use Modules\Sis\Enums\SyncTrigger;

final class StartNightlySync implements ShouldQueue
{
    use Queueable;

    public function handle(StartSync $action): void
    {
        try {
            $action->handle(SyncTrigger::Schedule);
        } catch (ValidationException) {
            // Not connected, paused, or somebody has just started one. All of these are fine.
        }
    }
}
