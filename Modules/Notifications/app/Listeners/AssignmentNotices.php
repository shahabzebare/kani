<?php

declare(strict_types=1);

namespace Modules\Notifications\Listeners;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Modules\Assignments\Enums\ReminderType;
use Modules\Assignments\Events\DeadlineReminderDue;
use Modules\Assignments\Events\DueDateMovedEarlier;
use Modules\Assignments\Events\ExtensionGranted;
use Modules\Assignments\Events\GradesReleased;
use Modules\Assignments\Events\WorkReturned;
use Modules\Assignments\Events\WorkSubmitted;
use Modules\Core\Enums\Queue;
use Modules\Courses\Contracts\CourseMembers;
use Modules\Courses\Data\ItemAccessData;
use Modules\Courses\Enums\CourseRole;
use Modules\Notifications\Contracts\Notifier;
use Modules\Notifications\Data\NotificationData;
use Modules\Notifications\Services\FindSubject;

/**
 * Runs on the queue, so the page that caused the event only waits for one short write to Redis.
 */
#[\Illuminate\Queue\Attributes\Queue(Queue::Notifications->value)]
final class AssignmentNotices implements ShouldQueue
{
    use InteractsWithQueue;

    public function __construct(
        private readonly Notifier $notifier,
        private readonly FindSubject $subjects,
        private readonly CourseMembers $members,
    ) {}

    public function graded(GradesReleased $event): void
    {
        $this->tell($event->isChange ? 'grades.changed_after_release' : 'assignment.graded', $this->thisTime(), $event->assignmentId, $event->studentIds);
    }

    public function returned(WorkReturned $event): void
    {
        $this->tell('assignment.returned', $this->thisTime(), $event->assignmentId, $event->studentIds);
    }

    public function reminder(DeadlineReminderDue $event): void
    {
        $type = $event->type === ReminderType::DueSoon ? 'assignment.due_soon' : 'assignment.overdue';

        $this->tell($type, "{$event->assignmentId}:{$event->dueAt->getTimestamp()}", $event->assignmentId, $event->studentIds, ['due' => $event->dueAt]);
    }

    public function earlier(DueDateMovedEarlier $event): void
    {
        $this->tell('assignment.deadline_changed_earlier', $this->thisTime(), $event->assignmentId, $event->studentIds, ['due' => $event->dueAt], $event->actorId);
    }

    public function extended(ExtensionGranted $event): void
    {
        $this->tell('assignment.extension_granted', $this->thisTime(), $event->assignmentId, $event->studentIds, ['due' => $event->dueAt], $event->actorId);
    }

    public function submitted(WorkSubmitted $event): void
    {
        $key = "{$event->submissionId}:{$event->submittedAt->getTimestamp()}";
        $this->tell('assignment.submission_receipt', $key, $event->assignmentId, [$event->studentId], ['at' => $event->submittedAt, 'code' => $event->receiptCode], $event->studentId);

        if ($event->notifyGraders) {
            $this->tell(
                $event->lateBySeconds > 0 ? 'assignment.late_submitted_for_grader' : 'assignment.submitted_for_grader',
                $key,
                $event->assignmentId,
                [...$this->members->activeIds($event->courseId, CourseRole::Teacher), ...$this->members->activeIds($event->courseId, CourseRole::Assistant)],
                route: 'assignments.submissions.index',
            );
        }
    }

    /**
     * @param  list<int>  $userIds
     * @param  array<string, string|CarbonImmutable>  $params
     */
    private function tell(string $type, string $key, int $assignmentId, array $userIds, array $params = [], ?int $actorId = null, string $route = 'assignments.show'): void
    {
        $access = $this->subjects->item($assignmentId, $userIds);

        if ($access instanceof ItemAccessData) {
            $this->notifier->send(new NotificationData(
                type: $type,
                key: $key,
                route: $route,
                routeParams: ['item' => $assignmentId],
                params: ['activity' => $access->item->title, 'course' => $access->course->title, ...$params],
                actorId: $actorId,
                courseId: $access->course->courseId,
                contentItemId: $assignmentId,
                subjectId: $assignmentId,
            ), $userIds);
        }
    }

    /**
     * For what can happen to the same assignment more than once. A job keeps its id when it is tried again.
     */
    private function thisTime(): string
    {
        return (string) $this->job?->uuid();
    }
}
