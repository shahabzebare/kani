<?php

declare(strict_types=1);

namespace Modules\Quizzes\ReadModels;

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
use Modules\Quizzes\Enums\AttemptState;

/**
 * When the quizzes of many courses open and close. A quiz is listed once: at its opening before that, then at its
 * closing. One without the date that comes next isn't listed.
 */
final readonly class QuizDeadlines implements ProvidesDeadlines
{
    /** The date that comes next, or the last one there was. Takes the present time as its binding. */
    private const string AT = 'case when q.opens_at > ? then q.opens_at else coalesce(q.closes_at, q.opens_at) end';

    /** The same for a student who may have an extension. */
    private const string OWN_AT = 'case when '.ExtendedTimes::OPENS_AT.' > ? then '.ExtendedTimes::OPENS_AT.' else coalesce('.ExtendedTimes::CLOSES_AT.', '.ExtendedTimes::OPENS_AT.') end';

    public function __construct(private ExtendedTimes $times) {}

    public function ofStudent(int $userId, array $courseIds, ?CarbonImmutable $from, ?CarbonImmutable $until): array
    {
        $own = DB::table('quiz_attempts as t')
            ->whereRaw('not t.is_preview')
            ->where('t.user_id', $userId)
            ->groupBy('t.quiz_id')
            ->selectRaw('t.quiz_id, bool_or(t.state <> ?) as finished, bool_or(t.state = ?) as started, max(t.deadline_at) filter (where t.state = ?) as deadline_at', array_fill(0, 3, AttemptState::InProgress->value));
        // A running attempt ends at its own time, which can be before the quiz closes.
        $at = 'coalesce(own.deadline_at, '.self::OWN_AT.')';

        $rows = $this->quizzes($courseIds)
            ->whereRaw('i.is_visible and s.is_visible')
            ->leftJoinSub($own, 'own', 'own.quiz_id', '=', 'q.id')
            ->leftJoinSub($this->times->ofStudent($userId, $courseIds), 'x', 'x.quiz_id', '=', 'q.id')
            ->whereRaw('coalesce('.ExtendedTimes::CLOSES_AT.', '.ExtendedTimes::OPENS_AT.') is not null')
            ->tap(fn (Builder $query) => $this->within($query, $at, $from, $until))
            ->selectRaw('q.id, q.course_id, i.title, '.ExtendedTimes::OPENS_AT.' as opens_at, '.ExtendedTimes::CLOSES_AT.' as closes_at, '.ExtendedTimes::IS_OWN." as extended, own.deadline_at, {$at} as at, coalesce(own.finished, false) as finished, coalesce(own.started, false) as started", [now()])
            ->get();
        $deadlines = [];

        /** @var object{id: int, course_id: int, title: string, opens_at: string|null, closes_at: string|null, deadline_at: string|null, extended: bool, at: string, finished: bool, started: bool} $row */
        foreach ($rows as $row) {
            $at = CarbonImmutable::parse($row->at);

            $status = match (true) {
                $row->started => DeadlineStatus::InProgress,
                $row->finished => DeadlineStatus::Submitted,
                $at->isFuture() => DeadlineStatus::Open,
                // It opened and stays open.
                $row->closes_at === null => null,
                default => DeadlineStatus::Missed,
            };

            if ($status instanceof DeadlineStatus) {
                $deadlines[] = new DeadlineData('quiz', $row->id, $row->course_id, $row->title, route('quizzes.show', $row->id, false), $at, $this->moment($row->opens_at, $row->deadline_at ?? $row->closes_at), status: $status, isExtended: $row->extended);
            }
        }

        return $deadlines;
    }

    public function ofTeacher(array $courseIds, ?CarbonImmutable $from, ?CarbonImmutable $until): array
    {
        $students = $this->activeStudents($courseIds)->groupBy('m.course_id')->selectRaw('m.course_id, count(*) as students');
        $work = $this->activeStudents($courseIds)
            ->join('quizzes as q', 'q.course_id', '=', 'm.course_id')
            ->join('quiz_attempts as t', fn (JoinClause $join) => $join->on('t.quiz_id', 'q.id')->on('t.user_id', 'm.user_id'))
            ->whereRaw('not t.is_preview')
            ->where('t.state', '<>', AttemptState::InProgress->value)
            ->tap(fn (Builder $query) => $this->within($query, self::AT, $from, $until))
            ->groupBy('q.id')
            ->selectRaw('q.id, count(distinct t.user_id) as submitted');

        $rows = $this->quizzes($courseIds)
            ->whereRaw('coalesce(q.closes_at, q.opens_at) is not null')
            ->leftJoinSub($students, 'class', 'class.course_id', '=', 'q.course_id')
            ->leftJoinSub($work, 'work', 'work.id', '=', 'q.id')
            ->tap(fn (Builder $query) => $this->within($query, self::AT, $from, $until))
            ->selectRaw('q.id, q.course_id, i.title, q.opens_at, q.closes_at, '.self::AT.' as at, coalesce(work.submitted, 0) as submitted, coalesce(class.students, 0) as students, (i.is_visible and s.is_visible) as visible', [now()])
            ->get();
        $deadlines = [];

        /** @var object{id: int, course_id: int, title: string, opens_at: string|null, closes_at: string|null, at: string, submitted: int, students: int, visible: bool} $row */
        foreach ($rows as $row) {
            $deadlines[] = new DeadlineData(
                type: 'quiz',
                id: $row->id,
                courseId: $row->course_id,
                title: $row->title,
                url: route('quizzes.show', $row->id, false),
                at: CarbonImmutable::parse($row->at),
                moment: $this->moment($row->opens_at, $row->closes_at),
                submitted: $row->submitted,
                students: $row->students,
                isVisible: $row->visible,
            );
        }

        return $deadlines;
    }

    private function moment(?string $opensAt, ?string $closesAt): DeadlineMoment
    {
        return $closesAt === null || ($opensAt !== null && CarbonImmutable::parse($opensAt)->isFuture()) ? DeadlineMoment::Opens : DeadlineMoment::Closes;
    }

    /**
     * @param  non-empty-list<int>  $courseIds
     */
    private function quizzes(array $courseIds): Builder
    {
        return DB::table('quizzes as q')
            ->join('content_items as i', 'i.id', '=', 'q.id')
            ->join('course_sections as s', 's.id', '=', 'i.section_id')
            ->whereIn('q.course_id', $courseIds)
            ->whereRaw('i.deleted_at is null and s.deleted_at is null');
    }

    /**
     * @param  literal-string  $at
     */
    private function within(Builder $query, string $at, ?CarbonImmutable $from, ?CarbonImmutable $until): void
    {
        $query
            ->when($from, fn (Builder $query) => $query->whereRaw("{$at} >= ?", [now(), $from]))
            ->when($until, fn (Builder $query) => $query->whereRaw("{$at} <= ?", [now(), $until]));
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
