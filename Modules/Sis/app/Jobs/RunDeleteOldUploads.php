<?php

declare(strict_types=1);

namespace Modules\Sis\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Modules\Sis\Actions\DeleteOldUploads;

final class RunDeleteOldUploads implements ShouldQueue
{
    use Queueable;

    public function handle(DeleteOldUploads $action): void
    {
        $action->handle();
    }
}
