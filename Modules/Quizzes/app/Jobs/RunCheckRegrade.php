<?php

declare(strict_types=1);

namespace Modules\Quizzes\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\UniqueFor;
use Modules\Core\Enums\Queue;
use Modules\Quizzes\Actions\CheckRegrade;
use Modules\Quizzes\Actions\FailRegrade;

/**
 * Not on the exam queue, so it never waits before or after the answers of students.
 */
#[UniqueFor(60)]
final class RunCheckRegrade implements ShouldBeUniqueUntilProcessing, ShouldQueue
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

    public function handle(CheckRegrade $action): void
    {
        $action->handle($this->regradeId);
    }

    public function failed(): void
    {
        resolve(FailRegrade::class)->handle($this->regradeId);
    }
}
