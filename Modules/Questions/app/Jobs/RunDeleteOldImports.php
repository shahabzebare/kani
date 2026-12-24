<?php

declare(strict_types=1);

namespace Modules\Questions\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Modules\Core\Enums\Queue;
use Modules\Questions\Actions\DeleteOldImports;

final class RunDeleteOldImports implements ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        $this->onQueue(Queue::Default);
    }

    public function handle(DeleteOldImports $action): void
    {
        $action->handle();
    }
}
