<?php

declare(strict_types=1);

namespace Modules\Assignments\ReadModels;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Assignments\Contracts\OwnDueDates;

/**
 * The only place that decides which extension counts for a student.
 *
 * An extension of the student's own wins over those of their groups, also when it is shorter, because a teacher gave
 * it to this person. Of several groups the latest date wins. Nobody ever has less time than the class. Who is in a
 * group is read each time, so somebody who joins or leaves one gets the right date at once.
 */
final readonly class ExtendedDates implements OwnDueDates
{
    /** The student's own due date, in a query with the assignment as "a" and one of the queries below joined as "x". */
    public const string DUE_AT = '(case when x.due_at > a.due_at then x.due_at else a.due_at end)';

    /** Until when the student can hand in. An extension that ends after the cut-off moves it. */
    public const string CUTOFF_AT = '(case when x.due_at > a.due_at and x.due_at > a.cutoff_at then x.due_at else a.cutoff_at end)';

    /**
     * The students who have an extension, with columns assignment_id, student_id and due_at.
     */
    public function ofAssignment(int $assignmentId): Builder
    {
        return $this->extensions()->where('e.assignment_id', $assignmentId);
    }

    /**
     * The same for one student in many courses.
     *
     * @param  list<int>  $courseIds
     */
    public function ofStudent(int $userId, array $courseIds): Builder
    {
        return $this->extensions()
            ->whereIn('e.course_id', $courseIds)
            ->whereRaw('(e.student_id = ? or m.user_id = ?)', [$userId, $userId]);
    }

    public function inCourses(Builder $courses): Builder
    {
        return DB::table('assignments as a')
            ->joinSub($this->extensions()->whereIn('e.course_id', $courses), 'x', 'x.assignment_id', '=', 'a.id')
            ->selectRaw('a.id, x.student_id as user_id, '.self::DUE_AT.' as due_at');
    }

    private function extensions(): Builder
    {
        return DB::table('assignment_extensions as e')
            ->leftJoin('course_group_members as gm', 'gm.group_id', '=', 'e.group_id')
            ->leftJoin('course_members as m', 'm.id', '=', 'gm.course_member_id')
            ->groupByRaw('e.assignment_id, coalesce(e.student_id, m.user_id)')
            ->selectRaw('e.assignment_id, coalesce(e.student_id, m.user_id) as student_id, coalesce(max(e.due_at) filter (where e.student_id is not null), max(e.due_at)) as due_at');
    }
}
