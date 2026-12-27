<?php

declare(strict_types=1);

namespace Modules\Notifications\Listeners;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Modules\Core\Enums\Queue;
use Modules\Courses\Contracts\CourseMembers;
use Modules\Courses\Data\ItemAccessData;
use Modules\Courses\Enums\CourseRole;
use Modules\Notifications\Contracts\Notifier;
use Modules\Notifications\Data\NotificationData;
use Modules\Notifications\Services\FindSubject;
use Modules\Quizzes\Events\AttemptSubmitted;
use Modules\Quizzes\Events\QuizRegraded;
use Modules\Quizzes\Events\QuizRescheduled;
use Modules\Quizzes\Events\StudentTimesChanged;

#[\Illuminate\Queue\Attributes\Queue(Queue::Notifications->value)]
final class QuizNotices implements ShouldQueue
{
    use InteractsWithQueue;

    /** A change further ahead can wait until the student looks at the course. */
    private const int HOURS_AHEAD = 72;

    public function __construct(
        private readonly Notifier $notifier,
        private readonly FindSubject $subjects,
        private readonly CourseMembers $members,
    ) {}

    public function submitted(AttemptSubmitted $event): void
    {
        $this->tell('quiz.submission_confirmation', (string) $event->attemptId, $event->quizId, [$event->userId], [
            'at' => $event->submittedAt,
            'code' => $event->receiptCode,
        ], $event->userId);
    }

    public function rescheduled(QuizRescheduled $event): void
    {
        $soon = now()->addHours(self::HOURS_AHEAD);
        $opens = array_filter([$event->opensAt, $event->openedAt]);
        $isSoon = $opens === [] || min($opens) <= $soon;
        $isOver = $event->closesAt?->isPast() === true;

        if ($isSoon && ! $isOver) {
            $this->tell('quiz.time_changed', (string) $this->job?->uuid(), $event->quizId, array_values(array_diff($this->members->activeIds($event->courseId, CourseRole::Student), $event->extendedUserIds)), [
                'opens' => $event->opensAt ?? '–',
                'closes' => $event->closesAt ?? '–',
            ], $event->actorId);
        }
    }

    /**
     * Always, also far ahead: it is about this student and not about the class.
     */
    public function ownTimes(StudentTimesChanged $event): void
    {
        if ($event->closesAt?->isPast() !== true) {
            $this->tell('quiz.time_changed', (string) $this->job?->uuid(), $event->quizId, $event->userIds, [
                'opens' => $event->opensAt ?? '–',
                'closes' => $event->closesAt ?? '–',
            ], $event->actorId);
        }
    }

    /**
     * The student is told that the mark changed. Neither the old nor the new one leaves Kani.
     */
    public function regraded(QuizRegraded $event): void
    {
        $this->tell('grades.changed_after_release', "quiz-regrade:{$event->regradeId}", $event->quizId, $event->studentIds, []);
    }

    /**
     * @param  list<int>  $userIds
     * @param  array<string, string|CarbonImmutable>  $params
     */
    private function tell(string $type, string $key, int $quizId, array $userIds, array $params, ?int $actorId = null): void
    {
        $access = $this->subjects->item($quizId, $userIds);

        if ($access instanceof ItemAccessData) {
            $this->notifier->send(new NotificationData(
                type: $type,
                key: $key,
                route: 'quizzes.show',
                routeParams: ['quiz' => $quizId],
                params: ['activity' => $access->item->title, 'course' => $access->course->title, ...$params],
                actorId: $actorId,
                courseId: $access->course->courseId,
                contentItemId: $quizId,
            ), $userIds);
        }
    }
}
