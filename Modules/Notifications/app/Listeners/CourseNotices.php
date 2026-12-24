<?php

declare(strict_types=1);

namespace Modules\Notifications\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Modules\Core\Enums\Queue;
use Modules\Courses\Contracts\CourseContents;
use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Events\CourseMembersAdded;
use Modules\Grades\Events\MarksReleased;
use Modules\Notifications\Contracts\Notifier;
use Modules\Notifications\Data\NotificationData;
use Modules\Notifications\Services\FindSubject;

#[\Illuminate\Queue\Attributes\Queue(Queue::Notifications->value)]
final class CourseNotices implements ShouldQueue
{
    use InteractsWithQueue;

    public function __construct(
        private readonly Notifier $notifier,
        private readonly FindSubject $subjects,
        private readonly CourseContents $contents,
    ) {}

    public function membersAdded(CourseMembersAdded $event): void
    {
        $this->tell('enrolment.added', $event->courseId, $event->userIds, 'courses.show');
    }

    public function marksReleased(MarksReleased $event): void
    {
        if ($event->contentItemId === null || $this->needsNotice($event->contentItemId)) {
            $this->tell('grades.released', $event->courseId, $event->userIds, 'grades.show');
        }
    }

    /**
     * Assignments announce their grades themselves, with feedback and with changes.
     */
    private function needsNotice(int $itemId): bool
    {
        $item = $this->contents->findMany([$itemId])[$itemId] ?? null;

        return $item !== null && $item->type !== 'assignment';
    }

    /**
     * @param  list<int>  $userIds
     */
    private function tell(string $type, int $courseId, array $userIds, string $route): void
    {
        $course = $this->subjects->course($courseId, $userIds);

        if ($course instanceof CourseAccessData) {
            $this->notifier->send(new NotificationData(
                type: $type,
                key: (string) $this->job?->uuid(),
                route: $route,
                routeParams: ['course' => $courseId],
                params: ['course' => $course->title],
                courseId: $courseId,
            ), $userIds);
        }
    }
}
