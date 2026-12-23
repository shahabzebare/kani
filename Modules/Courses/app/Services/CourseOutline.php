<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Illuminate\Support\Facades\Cache;
use Modules\Courses\Data\ActivityFactsData;
use Modules\Courses\Data\OutlineItemData;
use Modules\Courses\Data\OutlineSectionData;
use Modules\Courses\Enums\HiddenSections;
use Modules\Courses\Models\ContentItem;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\CourseSection;
use Modules\Courses\Queries\ContentItemQuery;
use Modules\Courses\Queries\CourseSectionQuery;

/**
 * The sections and items of a course page.
 *
 * This is the most visited page of the site, so its contents are cached in two versions, one for people who see hidden
 * content and one for everyone else. The course's structure_version is part of the key, so nothing has to be cleared.
 * No one's name, language or progress may get in here.
 */
final readonly class CourseOutline
{
    private const int SECONDS = 86400;

    public function __construct(private ActivityTypes $types) {}

    /**
     * @return array<array-key, mixed> a list of OutlineSectionData as arrays
     */
    public function sections(Course $course, bool $withHidden): array
    {
        $reader = $withHidden ? 'all' : 'shown';

        return Cache::remember(
            "courses:outline:{$course->id}:{$course->structure_version}:{$reader}",
            self::SECONDS,
            fn (): array => array_map(fn (OutlineSectionData $section): array => $section->toArray(), $this->build($course, $withHidden)),
        );
    }

    /**
     * @return list<OutlineSectionData>
     */
    private function build(Course $course, bool $withHidden): array
    {
        $sections = CourseSection::query()->ofCourse($course->id)
            ->when(! $withHidden && $course->hidden_sections === HiddenSections::Invisible, fn (CourseSectionQuery $query): CourseSectionQuery => $query->where('is_visible', true))
            ->get();

        $items = ContentItem::query()->notDeleted()
            ->where('course_id', $course->id)
            ->unless($withHidden, fn (ContentItemQuery $query): ContentItemQuery => $query->where('is_visible', true))
            ->orderBy('position')
            ->get()
            ->groupBy('section_id');

        // Items of a hidden section are dropped before their facts are looked up.
        $shown = [];

        foreach ($sections as $section) {
            $shown[$section->id] = $withHidden || $section->is_visible
                ? array_values($items->get($section->id)?->all() ?? [])
                : [];
        }

        $facts = $this->facts(array_merge(...array_values($shown)));

        return array_values($sections->map(fn (CourseSection $section): OutlineSectionData => new OutlineSectionData(
            id: $section->id,
            number: $section->position ?? 0,
            title: $section->title,
            summary: $withHidden || $section->is_visible ? $section->summary : null,
            isVisible: $section->is_visible,
            items: array_map(fn (ContentItem $item): OutlineItemData => $this->item($item, $facts), $shown[$section->id]),
        ))->all());
    }

    /**
     * @param  array<int, ActivityFactsData>  $facts
     */
    private function item(ContentItem $item, array $facts): OutlineItemData
    {
        $type = $this->types->get($item->type);

        return new OutlineItemData(
            id: $item->id,
            type: $item->type,
            title: $item->title,
            description: $item->show_description ? $item->description : null,
            isVisible: $item->is_visible,
            url: $type->url($item->id),
            editUrl: $type->editUrl($item->id),
            facts: $facts[$item->id] ?? new ActivityFactsData,
        );
    }

    /**
     * One question per type, not per item.
     *
     * @param  list<ContentItem>  $items
     * @return array<int, ActivityFactsData>
     */
    private function facts(array $items): array
    {
        $ids = [];

        foreach ($items as $item) {
            $ids[$item->type][] = $item->id;
        }

        $facts = [];

        foreach ($ids as $type => $idsOfType) {
            $facts += $this->types->get($type)->facts($idsOfType);
        }

        return $facts;
    }
}
