<?php

declare(strict_types=1);

namespace Modules\Quizzes\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\UniqueFor;
use Modules\Core\Enums\Queue;
use Modules\Quizzes\Actions\FlushAnswers;

#[UniqueFor(60)]
final class RunFlushAnswers implements ShouldBeUniqueUntilProcessing, ShouldQueue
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

    public function handle(FlushAnswers $action): void
    {
        $action->handle();
    }
}
