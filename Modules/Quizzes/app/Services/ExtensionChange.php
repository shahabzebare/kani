<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Closure;
use Illuminate\Support\Facades\DB;
use Modules\Courses\Contracts\CourseGroups;
use Modules\Courses\Contracts\CourseMembers;
use Modules\Courses\Enums\CourseRole;
use Modules\Quizzes\Actions\RescheduleAttempts;
use Modules\Quizzes\Models\Quiz;

/**
 * Everything that follows when extensions of a quiz change: who has new times is told, and attempts that are running
 * get their new deadline at once. Answers and finished attempts are never touched.
 */
final readonly class ExtensionChange
{
    public function __construct(
        private StudentTimes $times,
        private TimeNotices $notices,
        private RescheduleAttempts $reschedule,
        private CourseMembers $members,
        private CourseGroups $groups,
    ) {}

    /**
     * @param  list<int>  $studentIds  for extensions of their own
     * @param  int|null  $groupId  for the extension of a group
     * @param  Closure(Quiz): mixed  $change  gets the quiz as it is now
     */
    public function make(int $quizId, array $studentIds, ?int $groupId, int $actorId, Closure $change): void
    {
        DB::transaction(function () use ($quizId, $studentIds, $groupId, $actorId, $change): void {
            // Waits for students who are starting now, and holds back those who come next. See StartAttempt.
            $quiz = Quiz::query()->lockForUpdate()->findOrFail($quizId);
            $reached = $groupId === null ? $studentIds : $this->groups->memberIds($quiz->course_id, $groupId);
            $students = array_values(array_intersect($this->members->activeIds($quiz->course_id, CourseRole::Student), $reached));

            $before = $this->times->ofMany($quiz, $students);
            $change($quiz);
            $changed = $this->notices->send($before, $this->times->ofMany($quiz, $students), $actorId);

            $this->reschedule->handle($quiz, $changed);
        });
    }
}
