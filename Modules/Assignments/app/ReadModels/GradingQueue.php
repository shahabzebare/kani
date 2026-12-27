<?php

declare(strict_types=1);

namespace Modules\Assignments\ReadModels;

use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;
use Modules\Assignments\Data\QueueCountsData;
use Modules\Assignments\Data\WorkCountsData;
use Modules\Assignments\Enums\QueueFilter;
use Modules\Assignments\Enums\QueueSort;
use Modules\Assignments\Models\Assignment;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberStatus;

/**
 * Every student of an assignment's course, whether they handed in anything or not, sorted into the lists of the
 * grading queue. GradingState decides the same for one student.
 */
final readonly class GradingQueue
{
    private const string SUBMITTED = "coalesce(s.status = 'submitted', false)";

    private const string LATE = "coalesce(s.status = 'submitted' and s.submitted_at > ".ExtendedDates::DUE_AT.', false)';

    public function __construct(private ExtendedDates $dates) {}

    /**
     * @param  list<int>|null  $within  limits the list to these people
     */
    public function counts(Assignment $assignment, bool $hasPoints, ?array $within = null): QueueCountsData
    {
        $graded = $this->graded($hasPoints);
        $needsGrading = $this->needsGrading($assignment, $hasPoints);

        $row = (array) $this->students($assignment, $within)->selectRaw("
            count(*) as everyone,
            count(*) filter (where {$needsGrading}) as needs_grading,
            count(*) filter (where ".self::LATE.") as late,
            count(*) filter (where {$graded} and not {$needsGrading}) as graded,
            count(*) filter (where g.graded_at is not null and g.released_at is null) as not_released,
            count(*) filter (where not {$graded} and not {$needsGrading}) as not_submitted
        ")->first();

        return QueueCountsData::from([
            'all' => $row['everyone'],
            'needsGrading' => $row['needs_grading'],
            'late' => $row['late'],
            'graded' => $row['graded'],
            'notReleased' => $row['not_released'],
            'notSubmitted' => $row['not_submitted'],
        ]);
    }

    /**
     * @param  list<int>|null  $within  limits the list to these people
     * @return list<int> student ids. In order only for QueueSort::Submitted, first come first.
     */
    public function studentIds(Assignment $assignment, bool $hasPoints, QueueFilter $filter, QueueSort $sort, ?array $within): array
    {
        $graded = $this->graded($hasPoints);
        $needsGrading = $this->needsGrading($assignment, $hasPoints);

        $ids = $this->students($assignment, $within)
            ->whereRaw(match ($filter) {
                QueueFilter::All => 'true',
                QueueFilter::NeedsGrading => $needsGrading,
                QueueFilter::Late => self::LATE,
                QueueFilter::Graded => "{$graded} and not {$needsGrading}",
                QueueFilter::NotReleased => 'g.graded_at is not null and g.released_at is null',
                QueueFilter::NotSubmitted => "not {$graded} and not {$needsGrading}",
            })
            ->when($sort === QueueSort::Submitted, fn (Builder $query): Builder => $query->orderByRaw('case when '.self::SUBMITTED.' then s.submitted_at end nulls last'))
            ->orderBy('m.user_id')
            ->pluck('m.user_id');

        return array_values(array_filter($ids->all(), is_int(...)));
    }

    /**
     * How much is handed in and waiting in each assignment of a course.
     *
     * @return array<int, WorkCountsData> keyed by assignment id, only those with work
     */
    public function workOfCourse(int $courseId): array
    {
        $rows = DB::table('assignments as a')
            ->join('assignment_submissions as s', fn (JoinClause $join) => $join->on('s.assignment_id', 'a.id')->whereRaw("s.is_latest and s.status = 'submitted'"))
            ->join('course_members as m', fn (JoinClause $join) => $join->on('m.course_id', 'a.course_id')->on('m.user_id', 's.student_id'))
            ->leftJoin('assignment_grades as g', 'g.submission_id', 's.id')
            ->where('a.course_id', $courseId)
            ->tap($this->activeStudents(...))
            ->groupBy('a.id')
            ->selectRaw('a.id, count(*) as submitted, count(*) filter (where g.graded_at is null or s.submitted_at > g.graded_at) as "needsGrading"')
            ->get();

        $work = [];

        foreach ($rows as $row) {
            $counts = WorkCountsData::from((array) $row);
            $work[$counts->id] = $counts;
        }

        return $work;
    }

    /**
     * @param  list<int>|null  $within
     */
    private function students(Assignment $assignment, ?array $within): Builder
    {
        return DB::table('course_members as m')
            ->join('assignments as a', 'a.course_id', '=', 'm.course_id')
            ->leftJoin('assignment_submissions as s', fn (JoinClause $join) => $join->on('s.assignment_id', 'a.id')->on('s.student_id', 'm.user_id')->whereRaw('s.is_latest'))
            ->leftJoin('assignment_grades as g', 'g.submission_id', 's.id')
            ->leftJoinSub($this->dates->ofAssignment($assignment->id), 'x', 'x.student_id', '=', 'm.user_id')
            ->where('a.id', $assignment->id)
            ->when($within !== null, fn (Builder $query): Builder => $query->whereIntegerInRaw('m.user_id', $within ?? []))
            ->tap($this->activeStudents(...));
    }

    private function activeStudents(Builder $query): void
    {
        $query->where('m.role', CourseRole::Student->value)
            ->where('m.status', MemberStatus::Active->value)
            ->whereRaw('coalesce(m.starts_at <= now(), true) and coalesce(m.ends_at > now(), true)');
    }

    /**
     * Where the assignment has points, feedback alone is not a grade yet.
     *
     * @return literal-string
     */
    private function graded(bool $hasPoints): string
    {
        return $hasPoints ? '(g.points is not null)' : '(g.graded_at is not null)';
    }

    /**
     * Without anything to hand in, everyone waits for a grade from the start.
     *
     * @return literal-string
     */
    private function needsGrading(Assignment $assignment, bool $hasPoints): string
    {
        return $assignment->collectsWork()
            ? '('.self::SUBMITTED." and (not {$this->graded($hasPoints)} or s.submitted_at > g.graded_at))"
            : "(not {$this->graded($hasPoints)})";
    }
}
