<?php

declare(strict_types=1);

namespace Modules\Grades\ReadModels;

use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberStatus;
use Modules\Grades\Data\CourseGradeData;
use Modules\Grades\Enums\Audience;
use Modules\Grades\Services\Percent;

/**
 * The courses of one person with the total each student may see, in one query and one more for the number of pages.
 */
final readonly class MyCourseGrades
{
    public const int PER_PAGE = 30;

    public function __construct(private Percent $percent) {}

    /**
     * @return array{courses: list<CourseGradeData>, total: int}
     */
    public function page(int $userId, int $page): array
    {
        $courses = DB::table('course_members AS member')
            ->join('courses AS course', 'course.id', '=', 'member.course_id')
            ->where('member.user_id', $userId)->where('member.status', MemberStatus::Active->value)
            ->where(fn (Builder $query): Builder => $query->whereNull('member.starts_at')->orWhere('member.starts_at', '<=', now()))
            ->where(fn (Builder $query): Builder => $query->whereNull('member.ends_at')->orWhere('member.ends_at', '>', now()))
            ->whereNull('course.deleted_at')
            ->where(fn (Builder $query): Builder => $query->where('course.is_visible', true)->orWhere('member.role', '<>', CourseRole::Student->value));
        $total = $courses->count();

        $rows = $courses
            ->leftJoin('grade_categories AS root', fn (JoinClause $join): JoinClause => $join->on('root.course_id', '=', 'course.id')->whereNull('root.parent_id')->whereNull('root.deleted_at'))
            ->leftJoin('grade_results AS result', fn (JoinClause $join): JoinClause => $join->on('result.category_id', '=', 'root.id')->on('result.course_id', '=', 'course.id')
                ->on('result.user_id', '=', 'member.user_id')->where('result.audience', Audience::Student->value))
            ->orderByRaw('course.archived_at IS NOT NULL')->orderByDesc('course.starts_at')->orderBy('course.title')->orderBy('course.id')
            ->forPage($page, self::PER_PAGE)
            ->get(['course.id', 'course.code', 'course.title', 'course.archived_at', 'member.role', 'result.running_fraction', 'result.counted_items', 'result.total_items']);

        /** @var list<object{id: int, code: string, title: string, archived_at: string|null, role: string, running_fraction: string|null, counted_items: int|null, total_items: int|null}> $found */
        $found = $rows->all();

        return ['total' => $total, 'courses' => array_map(function (object $course): CourseGradeData {
            $isStudent = $course->role === CourseRole::Student->value;

            return new CourseGradeData(
                id: $course->id,
                code: $course->code,
                title: $course->title,
                url: route('grades.show', $course->id, false),
                isArchived: $course->archived_at !== null,
                isStudent: $isStudent,
                running: $isStudent ? $this->percent->of($course->running_fraction) : null,
                counted: $isStudent ? $course->counted_items ?? 0 : 0,
                total: $isStudent ? $course->total_items ?? 0 : 0,
            );
        }, $found)];
    }
}
