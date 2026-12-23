<?php

declare(strict_types=1);

namespace Modules\Quizzes\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\UniqueFor;
use Modules\Core\Enums\Queue;
use Modules\Quizzes\Actions\SubmitAttempt;
use Modules\Quizzes\Enums\SubmittedBy;

/**
 * Hands in an attempt whose time is over.
 */
#[UniqueFor(60)]
final class RunSubmitAttempt implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $attemptId)
    {
        $this->onQueue(Queue::Exam);
    }

    public function uniqueId(): string
    {
        return (string) $this->attemptId;
    }

    public function handle(SubmitAttempt $action): void
    {
        $action->handle($this->attemptId, SubmittedBy::Deadline);
    }
}
