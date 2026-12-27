<?php

declare(strict_types=1);

namespace Modules\Quizzes\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\UniqueFor;
use Modules\Core\Enums\Queue;
use Modules\Quizzes\Actions\ApplyRegrade;
use Modules\Quizzes\Actions\FailRegrade;

/**
 * Not on the exam queue. When the worker dies in the middle, PostgreSQL takes everything back and the next one starts again.
 */
#[UniqueFor(60)]
final class RunApplyRegrade implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $regradeId)
    {
        $this->onQueue(Queue::Grades);
    }

    public function uniqueId(): string
    {
        return (string) $this->regradeId;
    }

    public function handle(ApplyRegrade $action): void
    {
        $action->handle($this->regradeId);
    }

    public function failed(): void
    {
        resolve(FailRegrade::class)->handle($this->regradeId);
    }
}
