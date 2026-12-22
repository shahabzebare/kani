<?php

declare(strict_types=1);

namespace Modules\Files\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Modules\Files\Actions\DeleteExpiredUploads;

final class RunDeleteExpiredUploads implements ShouldQueue
{
    use Queueable;

    public function handle(DeleteExpiredUploads $action): void
    {
        $action->handle();
    }
}
