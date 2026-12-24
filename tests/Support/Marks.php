<?php

declare(strict_types=1);

namespace Tests\Support;

use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\Course;
use Modules\Grades\Actions\RecomputeCourse;
use Modules\Grades\Enums\Aggregation;
use Modules\Grades\Enums\Audience;
use Modules\Grades\Models\GradeCategory;
use Modules\Grades\Models\GradeEntry;
use Modules\Grades\Models\GradeItem;
use Modules\Grades\Models\GradeResult;
use Modules\Grades\Services\Gradebooks;
use Modules\Grades\Services\Placement;

/**
 * A gradebook to calculate with, written straight into the tables.
 */
final class Marks
{
    /**
     * @param  array<string, mixed>  $root
     */
    public static function root(Course $course, array $root = []): GradeCategory
    {
        resolve(Gradebooks::class)->open($course->id);
        $category = GradeCategory::query()->root($course->id)->sole();
        $category->update($root);

        return $category;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function category(GradeCategory $parent, string $name, array $attributes = []): GradeCategory
    {
        return GradeCategory::factory()->createOne(['course_id' => $parent->course_id, 'parent_id' => $parent->id, 'name' => ['en' => $name], 'aggregation' => Aggregation::Points, ...$attributes])->refresh();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function column(GradeCategory $category, string $name, float $max, array $attributes = []): GradeItem
    {
        return GradeItem::factory()->createOne([
            'course_id' => $category->course_id,
            'category_id' => $category->id,
            'name' => ['en' => $name],
            'max_points' => $max,
            'position' => resolve(Placement::class)->next($category->id),
            ...$attributes,
        ])->refresh();
    }

    /**
     * A new student with these marks.
     *
     * @param  list<array{GradeItem, float|array<string, mixed>|null}>  $marks  a number, or the values of the row
     */
    public static function student(Course $course, array $marks): int
    {
        $id = Campus::member($course, CourseRole::Student)->id;

        foreach ($marks as [$item, $mark]) {
            if ($mark !== null) {
                GradeEntry::factory()->createOne(['grade_item_id' => $item->id, 'user_id' => $id, ...(is_array($mark) ? $mark : ['manual_points' => $mark])]);
            }
        }

        return $id;
    }

    public static function total(int $userId, GradeCategory $category, Audience $audience = Audience::Staff): GradeResult
    {
        resolve(RecomputeCourse::class)->handle($category->course_id);

        return GradeResult::query()->totals($category->course_id, [$userId], $audience)->where('category_id', $category->id)->sole();
    }
}
