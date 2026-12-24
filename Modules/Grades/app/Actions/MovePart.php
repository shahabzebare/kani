<?php

declare(strict_types=1);

namespace Modules\Grades\Actions;

use Modules\Grades\Models\GradeCategory;
use Modules\Grades\Models\GradeItem;
use Modules\Grades\Services\Gradebooks;
use Modules\Grades\Services\OutlineReader;
use Modules\Grades\Services\Placement;

/**
 * Moves a column or category one place up or down inside its category.
 */
final readonly class MovePart
{
    public function __construct(
        private Gradebooks $gradebooks,
        private OutlineReader $outlines,
        private Placement $placement,
    ) {}

    public function handle(GradeCategory|GradeItem $part, bool $up): void
    {
        // The order decides which of two equal lowest marks is left out, so the totals are calculated again.
        $this->gradebooks->edit($part->course_id, function () use ($part, $up): void {
            $outline = $this->outlines->read($this->gradebooks->open($part->course_id));
            $around = $part instanceof GradeItem ? $part->category_id : $part->parent_id;

            $this->placement->move($outline->children[$around ?? 0] ?? [], $part, $up);
        });
    }
}
