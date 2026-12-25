<?php

declare(strict_types=1);

namespace Modules\Assignments\ReadModels;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;
use Modules\Courses\Contracts\ProvidesDeadlines;
use Modules\Courses\Data\DeadlineData;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\DeadlineMoment;
use Modules\Courses\Enums\DeadlineStatus;
use Modules\Courses\Enums\MemberStatus;

/**
 * The due dates of assignments in many courses. An assignment without one isn't listed.
 */
final readonly class AssignmentDeadlines implements ProvidesDeadlines
{
    public function __construct(private ExtendedDates $dates) {}

    public function ofStudent(int $userId, array $courseIds, ?CarbonImmutable $from, ?CarbonImmutable $until): array
    {
        $rows = $this->assignments($courseIds)
            ->leftJoinSub($this->dates->ofStudent($userId, $courseIds), 'x', 'x.assignment_id', '=', 'a.id')
            ->tap(fn (Builder $query) => $this->within($query, ExtendedDates::DUE_AT, $from, $until))
            ->whereRaw('i.is_visible and s.is_visible')
            ->leftJoin('assignment_submissions as w', fn (JoinClause $join) => $join->on('w.assignment_id', 'a.id')->where('w.student_id', $userId)->whereRaw('w.is_latest'))
            ->leftJoin('assignment_grades as g', 'g.submission_id', 'w.id')
            ->leftJoin('assignment_participant_states as p', fn (JoinClause $join) => $join->on('p.assignment_id', 'a.id')->where('p.student_id', $userId))
            // Only a released grade counts, so that nothing here shows that a grade exists before its release.
            ->selectRaw('a.id, a.course_id, i.title, '.ExtendedDates::DUE_AT.' as due_at, '.ExtendedDates::CUTOFF_AT." as cutoff_at, coalesce(x.due_at > a.due_at, false) as extended, (a.accepts_files or a.accepts_text) as collects, coalesce(w.status = 'submitted', false) as submitted, g.released_at is not null as graded, p.locked_at is not null as locked")
            ->get();
        $deadlines = [];

        /** @var object{id: int, course_id: int, title: string, due_at: string, cutoff_at: string|null, extended: bool, collects: bool, submitted: bool, graded: bool, locked: bool} $row */
        foreach ($rows as $row) {
            $dueAt = CarbonImmutable::parse($row->due_at);
            $cutoffAt = $row->cutoff_at === null ? null : CarbonImmutable::parse($row->cutoff_at);

            $status = match (true) {
                $row->submitted => DeadlineStatus::Submitted,
                $row->graded => DeadlineStatus::Graded,
                // Work on paper or a talk: Kani doesn't know who did it, so it can't say that somebody missed it.
                ! $row->collects => $dueAt->isPast() ? null : DeadlineStatus::Open,
                $row->locked, $cutoffAt?->isPast() === true => DeadlineStatus::Missed,
                default => $dueAt->isPast() ? DeadlineStatus::Overdue : DeadlineStatus::Open,
            };

            if ($status instanceof DeadlineStatus) {
                $deadlines[] = new DeadlineData('assignment', $row->id, $row->course_id, $row->title, route('assignments.show', $row->id, false), $dueAt, DeadlineMoment::Due, $cutoffAt, $status, isExtended: $row->extended);
            }
        }

        return $deadlines;
    }

    public function ofTeacher(array $courseIds, ?CarbonImmutable $from, ?CarbonImmutable $until): array
    {
        $students = $this->activeStudents($courseIds)->groupBy('m.course_id')->selectRaw('m.course_id, count(*) as students');
        $work = $this->activeStudents($courseIds)
            ->join('assignments as b', 'b.course_id', '=', 'm.course_id')
            ->join('assignment_submissions as w', fn (JoinClause $join) => $join->on('w.assignment_id', 'b.id')->on('w.student_id', 'm.user_id')->whereRaw("w.is_latest and w.status = 'submitted'"))
            ->tap(fn (Builder $query) => $this->within($query, 'b.due_at', $from, $until))
            ->groupBy('b.id')
            ->selectRaw('b.id, count(*) as submitted');

        $rows = $this->assignments($courseIds)
            ->tap(fn (Builder $query) => $this->within($query, 'a.due_at', $from, $until))
            ->leftJoinSub($students, 'class', 'class.course_id', '=', 'a.course_id')
            ->leftJoinSub($work, 'work', 'work.id', '=', 'a.id')
            ->selectRaw('a.id, a.course_id, i.title, a.due_at, a.cutoff_at, (a.accepts_files or a.accepts_text) as collects, coalesce(work.submitted, 0) as submitted, coalesce(class.students, 0) as students, (i.is_visible and s.is_visible) as visible')
            ->get();
        $deadlines = [];

        /** @var object{id: int, course_id: int, title: string, due_at: string, cutoff_at: string|null, collects: bool, submitted: int, students: int, visible: bool} $row */
        foreach ($rows as $row) {
            $deadlines[] = new DeadlineData(
                type: 'assignment',
                id: $row->id,
                courseId: $row->course_id,
                title: $row->title,
                url: route('assignments.show', $row->id, false),
                at: CarbonImmutable::parse($row->due_at),
                moment: DeadlineMoment::Due,
                lateUntil: $row->cutoff_at === null ? null : CarbonImmutable::parse($row->cutoff_at),
                submitted: $row->collects ? $row->submitted : null,
                students: $row->students,
                isVisible: $row->visible,
            );
        }

        return $deadlines;
    }

    /**
     * @param  non-empty-list<int>  $courseIds
     */
    private function assignments(array $courseIds): Builder
    {
        return DB::table('assignments as a')
            ->join('content_items as i', 'i.id', '=', 'a.id')
            ->join('course_sections as s', 's.id', '=', 'i.section_id')
            ->whereIn('a.course_id', $courseIds)
            ->whereNotNull('a.due_at')
            ->whereRaw('i.deleted_at is null and s.deleted_at is null');
    }

    /**
     * @param  literal-string  $dueAt
     */
    private function within(Builder $query, string $dueAt, ?CarbonImmutable $from, ?CarbonImmutable $until): void
    {
        $query
            ->when($from, fn (Builder $query) => $query->whereRaw("{$dueAt} >= ?", [$from]))
            ->when($until, fn (Builder $query) => $query->whereRaw("{$dueAt} <= ?", [$until]));
    }

    /**
     * @param  non-empty-list<int>  $courseIds
     */
    private function activeStudents(array $courseIds): Builder
    {
        return DB::table('course_members as m')
            ->whereIn('m.course_id', $courseIds)
            ->where('m.role', CourseRole::Student->value)
            ->where('m.status', MemberStatus::Active->value)
            ->whereRaw('coalesce(m.starts_at <= now(), true) and coalesce(m.ends_at > now(), true)');
    }
}
