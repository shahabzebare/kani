<?php

declare(strict_types=1);

namespace Modules\Quizzes\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\UniqueFor;
use Modules\Core\Enums\Queue;
use Modules\Quizzes\Actions\SendMarks;

/**
 * Waits a few seconds and is unique while it waits, so a quiz that ends for a thousand students sends their marks together.
 */
#[UniqueFor(60)]
final class RunSendMarks implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $quizId)
    {
        $this->onQueue(Queue::Grades)->delay(3);
    }

    public function uniqueId(): string
    {
        return (string) $this->quizId;
    }

    public function handle(SendMarks $action): void
    {
        $action->handle($this->quizId);
    }
}
