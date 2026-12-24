<?php

declare(strict_types=1);

namespace Modules\Grades\Actions;

use Modules\Grades\Enums\GradeEventType;
use Modules\Grades\Models\GradeCategory;
use Modules\Grades\Models\GradeItem;
use Modules\Grades\Services\Authors;
use Modules\Grades\Services\ColumnFacts;
use Modules\Grades\Services\ColumnRules;
use Modules\Grades\Services\Gradebooks;
use Modules\Grades\Services\GradeHistory;
use Modules\Grades\Services\OutlineReader;

/**
 * Removes an empty category. Columns of activities in the recycle bin move up, so they have a place to come back to.
 */
final readonly class DeleteCategory
{
    public function __construct(
        private Gradebooks $gradebooks,
        private OutlineReader $outlines,
        private Authors $authors,
        private GradeHistory $history,
        private ColumnRules $rules,
        private ColumnFacts $facts,
    ) {}

    public function handle(GradeCategory $category, int $actorId): void
    {
        $courseId = $category->course_id;

        $this->gradebooks->edit($courseId, function () use ($courseId, $category, $actorId): void {
            $outline = $this->outlines->read($this->gradebooks->open($courseId));
            $this->rules->refuse($category->is($outline->root), 'category', __('grades.error.delete_root'));
            $this->rules->refuse(($outline->children[$category->id] ?? []) !== [], 'category', __('grades.error.category_not_empty'));

            GradeItem::query()->where('category_id', $category->id)->update(['category_id' => $category->parent_id]);
            $category->update(['deleted_at' => now()]);
            $this->history->write($this->authors->of($courseId, $actorId), GradeEventType::CategoryRemoved, $courseId, old: ['category_id' => $category->id, ...$this->facts->of($category)]);
        });
    }
}
