<?php

declare(strict_types=1);

namespace Modules\Courses\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Modules\Courses\Actions\EmptyOldBins;

final class RunEmptyOldBins implements ShouldQueue
{
    use Queueable;

    public function handle(EmptyOldBins $action): void
    {
        $action->handle();
    }
}
