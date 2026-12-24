<?php

declare(strict_types=1);

namespace Modules\Grades\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\Attributes\UniqueFor;
use Modules\Core\Enums\Queue;
use Modules\Grades\Actions\RecomputeCourse;
use Modules\Grades\Models\Gradebook;
use Throwable;

/**
 * Calculates every total of a course again.
 *
 * It waits a few seconds and is unique while it waits, so a quiz that closes with a thousand submits causes a few
 * calculations and not a thousand.
 */
#[Tries(3)]
#[UniqueFor(300)]
final class RecomputeGradebook implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $courseId)
    {
        $this->onQueue(Queue::Grades)->delay(5);
    }

    public function uniqueId(): string
    {
        return (string) $this->courseId;
    }

    public function handle(RecomputeCourse $recompute): void
    {
        if (! $recompute->handle($this->courseId)) {
            dispatch(new self($this->courseId));
        }
    }

    /**
     * Teachers see that the totals are old, with a button to try again.
     */
    public function failed(?Throwable $exception): void
    {
        Gradebook::query()->whereKey($this->courseId)->update(['results_error' => $exception instanceof Throwable ? $exception::class : 'unknown']);
    }
}
