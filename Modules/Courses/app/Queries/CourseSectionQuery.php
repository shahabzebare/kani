<?php

declare(strict_types=1);

namespace Modules\Courses\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Courses\Models\CourseSection;

/**
 * @extends Builder<CourseSection>
 */
final class CourseSectionQuery extends Builder
{
    /**
     * The sections on the course page, in order.
     */
    public function ofCourse(int $courseId): self
    {
        return $this->where('course_id', $courseId)->notDeleted()->orderBy('position');
    }

    public function notDeleted(): self
    {
        return $this->whereNull('deleted_at');
    }

    public function nextPosition(int $courseId): int
    {
        $last = $this->toBase()->where('course_id', $courseId)->max('position');

        return is_int($last) ? $last + 1 : 0;
    }

    /**
     * @return list<int>
     */
    public function ids(): array
    {
        return array_values(array_map(fn (CourseSection $section): int => $section->id, $this->get(['id'])->all()));
    }

    /**
     * Numbers these sections 0, 1, 2 and so on, in one statement.
     *
     * @param  list<int>  $ids
     */
    public function placeInOrder(array $ids): void
    {
        DB::update(<<<'SQL'
            UPDATE course_sections SET position = placed.number - 1
            FROM unnest(?::bigint[]) WITH ORDINALITY AS placed (id, number)
            WHERE course_sections.id = placed.id AND course_sections.position IS DISTINCT FROM placed.number - 1
        SQL, ['{'.implode(',', $ids).'}']);
    }
}
