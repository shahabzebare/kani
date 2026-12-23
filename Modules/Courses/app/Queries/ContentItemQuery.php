<?php

declare(strict_types=1);

namespace Modules\Courses\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Courses\Models\ContentItem;

/**
 * @extends Builder<ContentItem>
 */
final class ContentItemQuery extends Builder
{
    public function notDeleted(): self
    {
        return $this->whereNull('content_items.deleted_at');
    }

    public function nextPosition(int $sectionId): int
    {
        $last = $this->toBase()->where('section_id', $sectionId)->max('position');

        return is_int($last) ? $last + 1 : 0;
    }

    /**
     * @return list<int>
     */
    public function idsInSection(int $sectionId): array
    {
        $items = $this->where('section_id', $sectionId)->orderBy('position')->get(['id']);

        return array_values(array_map(fn (ContentItem $item): int => $item->id, $items->all()));
    }

    /**
     * Makes these the items of a section, in this order, in one statement.
     *
     * @param  list<int>  $ids
     */
    public function placeInOrder(int $sectionId, array $ids): void
    {
        DB::update(<<<'SQL'
            UPDATE content_items SET section_id = ?, position = placed.number - 1
            FROM unnest(?::bigint[]) WITH ORDINALITY AS placed (id, number)
            WHERE content_items.id = placed.id
        SQL, [$sectionId, '{'.implode(',', $ids).'}']);
    }
}
