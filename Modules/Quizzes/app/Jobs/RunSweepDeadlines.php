<?php

declare(strict_types=1);

namespace Modules\Quizzes\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\UniqueFor;
use Modules\Core\Enums\Queue;
use Modules\Quizzes\Actions\SweepDeadlines;

#[UniqueFor(60)]
final class RunSweepDeadlines implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        $this->onQueue(Queue::Exam);
    }

    public function uniqueId(): string
    {
        return 'all';
    }

    public function handle(SweepDeadlines $action): void
    {
        $action->handle();
    }
}
