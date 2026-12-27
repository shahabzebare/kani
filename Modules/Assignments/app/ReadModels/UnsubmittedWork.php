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
 * Who still has to hand in something, for reminders. Students with an extension go by their own due date.
 */
final readonly class UnsubmittedWork
{
    public function __construct(private ExtendedDates $dates) {}

    /**
     * Assignments that students can see and hand in, due for the class or for somebody in it between two moments.
     *
     * @return list<int>
     */
    public function dueBetween(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $due = DB::table('assignments')->where('due_at', '>', $from)->where('due_at', '<=', $to)->select('id')
            ->union(DB::table('assignment_extensions')->where('due_at', '>', $from)->where('due_at', '<=', $to)->select('assignment_id'));

        $ids = DB::table('assignments as a')
            ->join('content_items as i', 'i.id', '=', 'a.id')
            ->join('course_sections as s', 's.id', '=', 'i.section_id')
            ->join('courses as c', 'c.id', '=', 'a.course_id')
            ->whereIn('a.id', $due)
            ->whereRaw('(a.accepts_files or a.accepts_text)')
            ->whereRaw('coalesce(a.opens_at <= now(), true)')
            ->whereRaw('i.is_visible and i.deleted_at is null and s.is_visible and s.deleted_at is null')
            ->whereRaw('c.is_visible and c.deleted_at is null and c.archived_at is null')
            ->orderBy('a.id')
            ->pluck('a.id');

        return array_values(array_filter($ids->all(), is_int(...)));
    }

    /**
     * Active students who can still hand in, did not, and were not reminded of their deadline between two moments.
     *
     * @return list<array{dueAt: CarbonImmutable, studentIds: list<int>}>
     */
    public function toRemind(Assignment $assignment, ReminderType $type, CarbonImmutable $from, CarbonImmutable $to): array
    {
        return $this->byDueDate($this->withoutWork($assignment)
            ->whereRaw(ExtendedDates::DUE_AT.' > ? and '.ExtendedDates::DUE_AT.' <= ?', [$from, $to])
            ->whereNotExists(DB::table('assignment_reminders_sent as r')
                ->where('r.assignment_id', $assignment->id)
                ->whereColumn('r.student_id', 'm.user_id')
                ->where('r.type', $type->value)
                ->whereRaw('r.due_at = '.ExtendedDates::DUE_AT)));
    }

    /**
     * Active students who handed in nothing, have no grade and can still hand in, by the date their work is due.
     *
     * @return list<array{dueAt: CarbonImmutable, studentIds: list<int>}>
     */
    public function studentsWithoutWork(Assignment $assignment): array
    {
        return $this->byDueDate($this->withoutWork($assignment));
    }

    /**
     * @return list<array{dueAt: CarbonImmutable, studentIds: list<int>}>
     */
    private function byDueDate(Builder $students): array
    {
        /** @var iterable<object{user_id: int, due_at: string}> $rows */
        $rows = $students->whereNotNull('a.due_at')->selectRaw('m.user_id, '.ExtendedDates::DUE_AT.' as due_at')->oldest('due_at')->orderBy('m.user_id')->get();
        $found = [];

        foreach ($rows as $row) {
            $found[$row->due_at][] = $row->user_id;
        }

        return array_map(
            fn (string $dueAt, array $studentIds): array => ['dueAt' => CarbonImmutable::parse($dueAt), 'studentIds' => $studentIds],
            array_keys($found),
            array_values($found),
        );
    }

    private function withoutWork(Assignment $assignment): Builder
    {
        return DB::table('course_members as m')
            ->join('assignments as a', 'a.course_id', '=', 'm.course_id')
            ->leftJoinSub($this->dates->ofAssignment($assignment->id), 'x', 'x.student_id', '=', 'm.user_id')
            ->where('a.id', $assignment->id)
            ->where('m.role', CourseRole::Student->value)
            ->where('m.status', MemberStatus::Active->value)
            ->whereRaw('coalesce(m.starts_at <= now(), true) and coalesce(m.ends_at > now(), true)')
            ->whereRaw('coalesce('.ExtendedDates::CUTOFF_AT.' > now(), true)')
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
