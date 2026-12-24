<?php

declare(strict_types=1);

namespace Modules\Assignments\ReadModels;

use Illuminate\Database\Query\Builder;
use Illuminate\Database\RecordNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * Where courses are in the university, for work that no signed-in person does.
 */
final readonly class CoursePlaces
{
    public function orgUnitOf(int $courseId): int
    {
        $unit = DB::table('courses')->where('id', $courseId)->value('org_unit_id');
        throw_unless(is_int($unit), RecordNotFoundException::class);

        return $unit;
    }

    /**
     * Assignments that take off points for late work and have grades, in courses that are still running. Rules that
     * change later never touch the marks of a finished course.
     *
     * @param  list<int>|null  $orgUnitIds  null for the whole university
     * @return list<int>
     */
    public function penalisedAssignments(?array $orgUnitIds = null, ?int $courseId = null): array
    {
        $ids = DB::table('assignments')
            ->join('courses', 'courses.id', '=', 'assignments.course_id')
            ->where('assignments.late_penalty_enabled', true)
            ->whereNull('courses.archived_at')
            ->whereNull('courses.deleted_at')
            ->whereRaw('coalesce(courses.ends_at > now(), true)')
            ->whereExists(DB::table('assignment_grades')->whereColumn('assignment_id', 'assignments.id')->whereNotNull('points'))
            ->when($orgUnitIds !== null, fn (Builder $query): Builder => $query->whereIn('courses.org_unit_id', $orgUnitIds ?? []))
            ->when($courseId !== null, fn (Builder $query): Builder => $query->where('courses.id', $courseId))
            ->orderBy('assignments.id')
            ->pluck('assignments.id');

        return array_values(array_filter($ids->all(), is_int(...)));
    }
}
