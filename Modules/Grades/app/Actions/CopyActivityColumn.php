<?php

declare(strict_types=1);

namespace Modules\Grades\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Grades\Enums\GradeEventType;
use Modules\Grades\Enums\ReleaseState;
use Modules\Grades\Models\GradeItem;
use Modules\Grades\Services\Authors;
use Modules\Grades\Services\Gradebooks;
use Modules\Grades\Services\GradeHistory;
use Modules\Grades\Services\Placement;

final readonly class CopyActivityColumn
{
    public function __construct(
        private Gradebooks $gradebooks,
        private Authors $authors,
        private GradeHistory $history,
        private Placement $placement,
    ) {}

    public function handle(int $fromContentItemId, int $toContentItemId): void
    {
        $original = GradeItem::query()->ofActivities([$fromContentItemId])->notDeleted()->first();

        if (! $original instanceof GradeItem) {
            return;
        }

        DB::transaction(function () use ($original, $toContentItemId): void {
            // A code is unique in the course, and a copy starts open whatever happened to the original.
            $copy = $original->replicate(['code', 'locked_at', 'locked_by', 'lock_at', 'release_at']);
            $copy->fill([
                'content_item_id' => $toContentItemId,
                'release_state' => ReleaseState::Released,
                'position' => $this->placement->next($original->category_id),
            ])->save();

            $this->history->write($this->authors->of($copy->course_id, null), GradeEventType::ItemCreated, $copy->course_id, $copy->id, new: ['copied_from' => $original->id]);
            $this->gradebooks->changed($copy->course_id);
        });
    }
}
