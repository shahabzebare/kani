<?php

declare(strict_types=1);

namespace Modules\Grades\Actions;

use Modules\Grades\Enums\GradeEventType;
use Modules\Grades\Models\GradeItem;
use Modules\Grades\Services\Authors;
use Modules\Grades\Services\ColumnFacts;
use Modules\Grades\Services\ColumnRules;
use Modules\Grades\Services\Gradebooks;
use Modules\Grades\Services\GradeHistory;

/**
 * Removes a column made by hand. Its marks and history stay in the database.
 */
final readonly class DeleteColumn
{
    public function __construct(
        private Gradebooks $gradebooks,
        private Authors $authors,
        private GradeHistory $history,
        private ColumnRules $rules,
        private ColumnFacts $facts,
    ) {}

    public function handle(GradeItem $column, int $actorId): void
    {
        $this->gradebooks->edit($column->course_id, function () use ($column, $actorId): void {
            $item = GradeItem::query()->notDeleted()->lock('for no key update')->findOrFail($column->id);
            $this->rules->refuse($item->content_item_id !== null, 'column', __('grades.error.delete_activity'));
            $this->rules->refuse($item->locked_at !== null, 'column', __('grades.error.column_locked'));

            $item->update(['deleted_at' => now()]);
            $this->history->write($this->authors->of($item->course_id, $actorId), GradeEventType::ItemRemoved, $item->course_id, $item->id, old: $this->facts->of($item));
        });
    }
}
