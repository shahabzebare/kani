<?php

declare(strict_types=1);

namespace Modules\Quizzes\ReadModels;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Quizzes\Contracts\OwnClosingTimes;

/**
 * The only place that decides which extension counts for a student.
 *
 * Opening, closing and extra minutes are decided one by one. What the student has of their own wins over their groups.
 * Of several groups the kindest wins: the earliest opening, the latest closing, the most minutes. Extra minutes also
 * move the closing time, unless the extension sets one, because a student who starts with the class would otherwise
 * be stopped by it. Who is in a group is read each time.
 */
final readonly class ExtendedTimes implements OwnClosingTimes
{
    /** For a query with the quiz as "q" and one of the queries below joined as "x". */
    public const string OPENS_AT = 'coalesce(x.opens_at, q.opens_at)';

    public const string CLOSES_AT = 'coalesce(x.closes_at, q.closes_at + make_interval(mins => coalesce(x.extra_minutes, 0)))';

    public const string TIME_LIMIT = '(q.time_limit_seconds + coalesce(x.extra_minutes, 0) * 60)';

    /** Whether anything differs from the class. */
    public const string IS_OWN = '(('.self::OPENS_AT.', '.self::CLOSES_AT.', '.self::TIME_LIMIT.') is distinct from (q.opens_at, q.closes_at, q.time_limit_seconds))';

    /**
     * The students who have an extension, with columns quiz_id, student_id, opens_at, closes_at and extra_minutes.
     */
    public function ofQuiz(int $quizId): Builder
    {
        // Without a binding, for RescheduleAttempts.
        return $this->extensions()->whereIntegerInRaw('e.quiz_id', [$quizId]);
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
        return DB::table('quizzes as q')
            ->joinSub($this->extensions()->whereIn('e.course_id', $courses), 'x', 'x.quiz_id', '=', 'q.id')
            ->selectRaw('q.id, x.student_id as user_id, '.self::CLOSES_AT.' as closes_at');
    }

    /**
     * When the last student has to be finished, so that answers can be shown. Null for a quiz that never closes.
     */
    public function lastClose(int $quizId): ?CarbonImmutable
    {
        $last = DB::table('quizzes as q')->leftJoin('quiz_extensions as x', 'x.quiz_id', '=', 'q.id')
            ->where('q.id', $quizId)
            ->whereNotNull('q.closes_at')
            ->selectRaw('max(greatest(q.closes_at, '.self::CLOSES_AT.')) as last')
            ->value('last');

        return is_string($last) ? CarbonImmutable::parse($last) : null;
    }

    private function extensions(): Builder
    {
        return DB::table('quiz_extensions as e')
            ->leftJoin('course_group_members as gm', 'gm.group_id', '=', 'e.group_id')
            ->leftJoin('course_members as m', 'm.id', '=', 'gm.course_member_id')
            ->groupByRaw('e.quiz_id, coalesce(e.student_id, m.user_id)')
            ->selectRaw(<<<'SQL'
                e.quiz_id,
                coalesce(e.student_id, m.user_id) as student_id,
                coalesce(min(e.opens_at) filter (where e.student_id is not null), min(e.opens_at)) as opens_at,
                coalesce(max(e.closes_at) filter (where e.student_id is not null), max(e.closes_at)) as closes_at,
                coalesce(max(e.extra_minutes) filter (where e.student_id is not null), max(e.extra_minutes))::integer as extra_minutes
            SQL);
    }
}
