<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Carbon\CarbonImmutable;
use Modules\Courses\Data\BinEntryData;
use Modules\Courses\Models\ContentItem;
use Modules\Courses\Models\CourseSection;

final readonly class RecycleBin
{
    private const int LIMIT = 200;

    public function __construct(private ActivityTypes $types) {}

    /**
     * Newest first. The bin is emptied after a few days, so it stays short.
     *
     * @return list<BinEntryData>
     */
    public function entries(int $courseId): array
    {
        $sections = CourseSection::query()->where('course_id', $courseId)->whereNotNull('deleted_at')
            ->withCount('items')->latest('deleted_at')->limit(self::LIMIT)->get();
        $items = ContentItem::query()->where('course_id', $courseId)->whereNotNull('deleted_at')->whereNull('delete_batch_id')
            ->latest('deleted_at')->limit(self::LIMIT)->get();

        $entries = [
            ...$sections->map(fn (CourseSection $section): BinEntryData => $this->entry($section, null, 'courses', $section->items_count ?? 0))->all(),
            ...$items->map(fn (ContentItem $item): BinEntryData => $this->entry($item, $item->type, $this->types->get($item->type)->icon(), 0))->all(),
        ];

        usort($entries, fn (BinEntryData $first, BinEntryData $second): int => $second->deletedAt <=> $first->deletedAt);

        return $entries;
    }

    private function entry(ContentItem|CourseSection $deleted, ?string $type, string $icon, int $itemCount): BinEntryData
    {
        $deletedAt = $deleted->deleted_at ?? CarbonImmutable::now();

        return new BinEntryData(
            id: $deleted->id,
            isSection: $type === null,
            title: $deleted->title,
            icon: $icon,
            itemCount: $itemCount,
            deletedAt: $deletedAt,
            goneAt: $deletedAt->addDays(config()->integer('courses.bin_days')),
        );
    }
}
