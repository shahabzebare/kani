<?php

declare(strict_types=1);

namespace Modules\Sis\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Modules\Sis\Actions\CleanUpSync;

final class RunCleanUpSync implements ShouldQueue
{
    use Queueable;

    public function handle(CleanUpSync $action): void
    {
        $action->handle();
    }
}
