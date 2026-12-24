<?php

declare(strict_types=1);

namespace Modules\Quizzes\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Modules\Core\Enums\Queue;
use Modules\Quizzes\Actions\GradeAttempt;

final class RunGradeAttempt implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $attemptId)
    {
        $this->onQueue(Queue::Exam);
    }

    public function handle(GradeAttempt $action): void
    {
        $action->handle($this->attemptId);
    }
}
