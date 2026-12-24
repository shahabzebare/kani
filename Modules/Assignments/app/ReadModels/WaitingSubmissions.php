<?php

declare(strict_types=1);

namespace Modules\Assignments\ReadModels;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;
use Modules\Courses\Contracts\ProvidesWaitingWork;
use Modules\Courses\Data\WaitingWorkData;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberStatus;

/**
 * Handed in and not graded, or handed in again after the grade, as the list of a course's assignments counts it.
 */
final readonly class WaitingSubmissions implements ProvidesWaitingWork
{
    public function waiting(array $courseIds): array
    {
        $rows = DB::table('assignments as a')
            ->join('content_items as i', 'i.id', '=', 'a.id')
            ->join('course_sections as s', 's.id', '=', 'i.section_id')
            ->join('assignment_submissions as w', fn (JoinClause $join) => $join->on('w.assignment_id', 'a.id')->whereRaw("w.is_latest and w.status = 'submitted'"))
            ->join('course_members as m', fn (JoinClause $join) => $join->on('m.course_id', 'a.course_id')->on('m.user_id', 'w.student_id'))
            ->leftJoin('assignment_grades as g', 'g.submission_id', 'w.id')
            ->whereIn('a.course_id', $courseIds)
            ->whereRaw('i.deleted_at is null and s.deleted_at is null')
            ->whereRaw('(g.graded_at is null or w.submitted_at > g.graded_at)')
            ->where('m.role', CourseRole::Student->value)
            ->where('m.status', MemberStatus::Active->value)
            ->whereRaw('coalesce(m.starts_at <= now(), true) and coalesce(m.ends_at > now(), true)')
            ->groupBy('a.id', 'i.id')
            ->selectRaw('a.id, a.course_id, i.title, count(*) as waiting, min(w.submitted_at) as since')
            ->get();
        $work = [];

        /** @var object{id: int, course_id: int, title: string, waiting: int, since: string} $row */
        foreach ($rows as $row) {
            $work[] = new WaitingWorkData('assignment', $row->id, $row->course_id, $row->title, route('assignments.submissions.index', $row->id, false), $row->waiting, CarbonImmutable::parse($row->since));
        }

        return $work;
    }
}
