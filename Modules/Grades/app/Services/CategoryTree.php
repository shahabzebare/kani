<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Modules\Core\Enums\Locale;
use Modules\Grades\Data\CategoryOptionData;
use Modules\Grades\Models\GradeCategory;

/**
 * The categories of a course in the order of the gradebook.
 */
final readonly class CategoryTree
{
    /**
     * @return list<CategoryOptionData>
     */
    public function options(int $courseId): array
    {
        $children = [];

        foreach (GradeCategory::query()->inCourse($courseId)->orderBy('position')->orderBy('id')->get() as $category) {
            $children[$category->parent_id ?? 0][] = $category;
        }

        return $this->under(0, 0, $children);
    }

    public function name(GradeCategory $category): string
    {
        return $category->parent_id === null
            ? __('grades.course_total')
            : $this->pick($category->name);
    }

    /**
     * @param  array<string, string>  $names  one entry per language
     */
    public function pick(array $names): string
    {
        return Locale::from(app()->getLocale())->pick($names);
    }

    /**
     * @param  array<int, list<GradeCategory>>  $children  keyed by the parent's id
     * @return list<CategoryOptionData>
     */
    private function under(int $parentId, int $depth, array $children): array
    {
        $options = [];

        foreach ($children[$parentId] ?? [] as $category) {
            $name = $category->parent_id === null ? __('grades.no_category') : $this->name($category);
            $options = [...$options, new CategoryOptionData($category->id, $name, $depth), ...$this->under($category->id, $depth + 1, $children)];
        }

        return $options;
    }
}
