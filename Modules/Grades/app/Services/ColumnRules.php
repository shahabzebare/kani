<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Illuminate\Validation\ValidationException;
use Modules\Grades\Models\GradeCategory;
use Modules\Grades\Models\GradeItem;

/**
 * What must be true for a column or category before it is saved.
 */
final readonly class ColumnRules
{
    /** Categories inside categories inside the course. */
    private const int DEPTH = 2;

    public function __construct(private OutlineReader $outlines) {}

    /**
     * @throws ValidationException
     */
    public function checkCode(int $courseId, ?GradeItem $item, ?string $code): void
    {
        $taken = $code !== null && GradeItem::query()->inCourse($courseId)->where('code', $code)->whereKeyNot($item->id ?? 0)->exists();

        $this->refuse($taken, 'code', __('grades.error.code_taken'));
    }

    /**
     * Leaving out the lowest mark is only fair between columns that weigh the same, so extra credit doesn't fit.
     *
     * @throws ValidationException
     */
    public function checkExtraCredit(GradeCategory $category, bool $isExtraCredit): void
    {
        $this->refuse($isExtraCredit && $category->drop_lowest > 0, 'isExtraCredit', __('grades.error.extra_with_drop'));
    }

    /**
     * @param  list<GradeCategory|GradeItem>  $children
     *
     * @throws ValidationException
     */
    public function checkDrop(GradeCategory $category, array $children): void
    {
        if ($category->drop_lowest === 0 || $children === []) {
            return;
        }

        $this->refuse(! $this->outlines->canDrop($category, $children), 'dropLowest', __('grades.error.drop_unequal'));
        $this->refuse($category->drop_lowest >= count($children), 'dropLowest', __('grades.error.drop_too_many'));
    }

    /**
     * @throws ValidationException
     */
    public function checkParent(GradebookOutline $outline, ?GradeCategory $category, int $parentId): void
    {
        $depth = 1;

        for ($parent = $outline->categories[$parentId] ?? null; $parent instanceof GradeCategory && $parent->parent_id !== null; $parent = $outline->categories[$parent->parent_id]) {
            $this->refuse($category instanceof GradeCategory && $parent->is($category), 'parentId', __('grades.error.inside_itself'));
            $depth++;
        }

        $this->refuse(! isset($outline->categories[$parentId]), 'parentId', __('grades.error.no_such_category'));
        $this->refuse($depth + ($category instanceof GradeCategory ? $this->height($outline, $category) : 0) > self::DEPTH, 'parentId', __('grades.error.too_deep'));
    }

    /**
     * @phpstan-assert false $isWrong
     *
     * @throws ValidationException
     */
    public function refuse(bool $isWrong, string $field, string $message): void
    {
        if ($isWrong) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }

    private function height(GradebookOutline $outline, GradeCategory $category): int
    {
        $heights = array_map(
            fn (GradeCategory|GradeItem $child): int => $child instanceof GradeCategory ? 1 + $this->height($outline, $child) : 0,
            $outline->children[$category->id] ?? [],
        );

        return max([0, ...$heights]);
    }
}
