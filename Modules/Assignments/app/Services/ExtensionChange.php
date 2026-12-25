<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Assignments\Events\DueDateMovedEarlier;
use Modules\Assignments\Events\ExtensionGranted;
use Modules\Assignments\Jobs\RunRecalculatePenalties;
use Modules\Assignments\Models\Assignment;
use Modules\Courses\Contracts\CourseGroups;
use Modules\Courses\Contracts\CourseMembers;
use Modules\Courses\Enums\CourseRole;

/**
 * Everything that follows when extensions change. What counts is how the date of each student moved: a shorter group
 * extension, for example, changes nothing for somebody who has one of their own.
 */
final readonly class ExtensionChange
{
    public function __construct(
        private StudentDates $dates,
        private CourseMembers $members,
        private CourseGroups $groups,
        private Gradebook $gradebook,
    ) {}

    /**
     * Makes a change, tells the students whose date moved and works out their late penalties again. Work that is handed
     * in stays as it is, whatever happens to the date.
     *
     * @param  list<int>  $studentIds  for extensions of their own
     * @param  int|null  $groupId  for the extension of a group
     * @param  Closure(Assignment): mixed  $change  gets the assignment as it is now
     *
     * @throws ValidationException
     */
    public function make(int $assignmentId, array $studentIds, ?int $groupId, int $actorId, Closure $change): void
    {
        DB::transaction(function () use ($assignmentId, $studentIds, $groupId, $actorId, $change): void {
            // One change at a time. Students can hand in meanwhile.
            $assignment = Assignment::query()->lock('for no key update')->findOrFail($assignmentId);
            throw_if($this->gradebook->isLocked($assignment->id), ValidationException::withMessages(['dueAt' => __('assignments.extensions.grades_final')]));
            $reached = $groupId === null ? $studentIds : $this->groups->memberIds($assignment->course_id, $groupId);
            $students = array_values(array_intersect($this->members->activeIds($assignment->course_id, CourseRole::Student), $reached));

            $before = $this->dates->ofMany($assignment, $students);
            $change($assignment);
            $after = $this->dates->ofMany($assignment, $students);

            $this->follow($assignment, $before, $after, $actorId);
        });
    }

    /**
     * @param  array<int, Assignment>  $before
     * @param  array<int, Assignment>  $after
     */
    private function follow(Assignment $assignment, array $before, array $after, int $actorId): void
    {
        $later = [];
        $earlier = [];

        foreach ($after as $studentId => $own) {
            $was = $before[$studentId]->due_at;
            $is = $own->due_at;

            if ($is === null || $was === null || $is->equalTo($was)) {
                continue;
            }

            if ($is > $was) {
                $later[$is->getTimestamp()][] = $studentId;
            } else {
                $earlier[$is->getTimestamp()][] = $studentId;
            }
        }

        foreach ($later as $dueAt => $studentIds) {
            event(new ExtensionGranted($assignment->course_id, $assignment->id, $actorId, CarbonImmutable::createFromTimestamp($dueAt), $studentIds));
        }

        foreach ($earlier as $dueAt => $studentIds) {
            event(new DueDateMovedEarlier($assignment->course_id, $assignment->id, $actorId, CarbonImmutable::createFromTimestamp($dueAt), $studentIds));
        }

        $moved = array_merge(...$later, ...$earlier);

        if ($moved !== [] && $assignment->late_penalty_enabled) {
            dispatch(new RunRecalculatePenalties($assignment->id, $moved))->afterCommit();
        }
    }
}
