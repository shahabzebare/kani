<?php

declare(strict_types=1);

namespace Modules\Grades\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Grades\Models\GradeItem;
use Modules\Grades\Services\Gradebooks;

/**
 * Deletes the columns of activities that are deleted for good. Their history stays.
 */
final readonly class PurgeActivityColumns
{
    public function __construct(private Gradebooks $gradebooks) {}

    /**
     * @param  list<int>  $contentItemIds
     */
    public function handle(array $contentItemIds): void
    {
        DB::transaction(function () use ($contentItemIds): void {
            $items = GradeItem::query()->ofActivities($contentItemIds)->get(['id', 'course_id']);
            GradeItem::query()->whereKey($items->modelKeys())->delete();

            foreach ($items->unique('course_id')->sortBy('course_id') as $item) {
                $this->gradebooks->changed($item->course_id);
            }
        });
    }
}
