<?php

declare(strict_types=1);

namespace Modules\Quizzes\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Modules\Core\Enums\Queue;
use Modules\Quizzes\Actions\GradeAttempt;

/**
 * Comes back later while the marks of its quiz are being corrected, so it never holds a worker of the exam queue.
 */
final class RunGradeAttempt implements ShouldQueue
{
    use Queueable;

    private const int PAUSE_SECONDS = 2;

    public function __construct(public readonly int $attemptId)
    {
        $this->onQueue(Queue::Exam);
    }

    public function handle(GradeAttempt $action): void
    {
        if (! $action->handle($this->attemptId)) {
            dispatch(new self($this->attemptId))->delay(self::PAUSE_SECONDS);
        }
    }
}
