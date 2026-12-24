<?php

declare(strict_types=1);

namespace Modules\Assignments\ReadModels;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Assignments\Enums\ReminderType;
use Modules\Assignments\Models\Assignment;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberStatus;

/**
 * Who still has to hand in something, for reminders.
 */
final readonly class UnsubmittedWork
{
    /**
     * Assignments that students can see and hand in, due between two moments.
     *
     * @return list<int>
     */
    public function dueBetween(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $ids = DB::table('assignments as a')
            ->join('content_items as i', 'i.id', '=', 'a.id')
            ->join('course_sections as s', 's.id', '=', 'i.section_id')
            ->join('courses as c', 'c.id', '=', 'a.course_id')
            ->where('a.due_at', '>', $from)
            ->where('a.due_at', '<=', $to)
            ->whereRaw('(a.accepts_files or a.accepts_text)')
            ->whereRaw('coalesce(a.opens_at <= now(), true) and coalesce(a.cutoff_at > now(), true)')
            ->whereRaw('i.is_visible and i.deleted_at is null and s.is_visible and s.deleted_at is null')
            ->whereRaw('c.is_visible and c.deleted_at is null and c.archived_at is null')
            ->orderBy('a.id')
            ->pluck('a.id');

        return array_values(array_filter($ids->all(), is_int(...)));
    }

    /**
     * Active students who handed in nothing, have no grade, can still hand in and were not reminded of this deadline.
     *
     * @return list<int> student ids
     */
    public function studentsToRemind(Assignment $assignment, ReminderType $type): array
    {
        $ids = $this->withoutWork($assignment)
            ->whereNotExists(DB::table('assignment_reminders_sent as r')
                ->where('r.assignment_id', $assignment->id)
                ->whereColumn('r.student_id', 'm.user_id')
                ->where('r.type', $type->value)
                ->where('r.due_at', $assignment->due_at))
            ->orderBy('m.user_id')
            ->pluck('m.user_id');

        return array_values(array_filter($ids->all(), is_int(...)));
    }

    /**
     * Active students who handed in nothing, have no grade and can still hand in.
     *
     * @return list<int> student ids
     */
    public function studentsWithoutWork(Assignment $assignment): array
    {
        return array_values(array_filter($this->withoutWork($assignment)->orderBy('m.user_id')->pluck('m.user_id')->all(), is_int(...)));
    }

    private function withoutWork(Assignment $assignment): Builder
    {
        return DB::table('course_members as m')
            ->where('m.course_id', $assignment->course_id)
            ->where('m.role', CourseRole::Student->value)
            ->where('m.status', MemberStatus::Active->value)
            ->whereRaw('coalesce(m.starts_at <= now(), true) and coalesce(m.ends_at > now(), true)')
            ->whereNotExists(DB::table('assignment_submissions as s')
                ->leftJoin('assignment_grades as g', 'g.submission_id', '=', 's.id')
                ->where('s.assignment_id', $assignment->id)
                ->whereColumn('s.student_id', 'm.user_id')
                ->whereRaw("s.is_latest and (s.status = 'submitted' or g.graded_at is not null)"))
            ->whereNotExists(DB::table('assignment_participant_states as p')
                ->where('p.assignment_id', $assignment->id)
                ->whereColumn('p.student_id', 'm.user_id')
                ->whereNotNull('p.locked_at'));
    }
}
