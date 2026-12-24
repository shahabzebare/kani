<?php

declare(strict_types=1);

namespace Modules\Quizzes\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Modules\Core\Enums\Queue;
use Modules\Quizzes\Actions\DeleteOldPreviews;

final class RunDeleteOldPreviews implements ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        $this->onQueue(Queue::Default);
    }

    public function handle(DeleteOldPreviews $action): void
    {
        $action->handle();
    }
}
