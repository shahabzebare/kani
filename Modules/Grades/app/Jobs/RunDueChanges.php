<?php

declare(strict_types=1);

namespace Modules\Grades\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Modules\Core\Enums\Queue;
use Modules\Grades\Actions\ApplyDueChanges;

final class RunDueChanges implements ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        $this->onQueue(Queue::Grades);
    }

    public function handle(ApplyDueChanges $action): void
    {
        $action->handle();
    }
}
