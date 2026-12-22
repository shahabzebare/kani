<?php

declare(strict_types=1);

namespace Modules\Files\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Modules\Files\Actions\DeleteUnusedBlobs;

final class RunDeleteUnusedBlobs implements ShouldQueue
{
    use Queueable;

    public function handle(DeleteUnusedBlobs $action): void
    {
        $action->handle();
    }
}
