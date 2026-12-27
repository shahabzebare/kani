<?php

declare(strict_types=1);

namespace Modules\Quizzes\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Modules\Core\Enums\Queue;
use Modules\Quizzes\Actions\RescheduleStudents;

final class RunRescheduleStudents implements ShouldQueue
{
    use Queueable;

    /**
     * @param  list<int>  $userIds
     */
    public function __construct(
        public readonly int $courseId,
        public readonly array $userIds,
    ) {
        $this->onQueue(Queue::Exam);
    }

    public function handle(RescheduleStudents $action): void
    {
        $action->handle($this->courseId, $this->userIds);
    }
}
