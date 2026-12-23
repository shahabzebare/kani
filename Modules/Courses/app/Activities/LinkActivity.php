<?php

declare(strict_types=1);

namespace Modules\Courses\Activities;

use Modules\Courses\Contracts\ActivityType;
use Modules\Courses\Data\ActivityFactsData;
use Modules\Courses\Enums\ActivityGroup;
use Modules\Courses\Models\ContentLink;

final readonly class LinkActivity implements ActivityType
{
    public function key(): string
    {
        return 'link';
    }

    public function group(): ActivityGroup
    {
        return ActivityGroup::Resource;
    }

    public function icon(): string
    {
        return 'link';
    }

    public function label(): string
    {
        return __('courses.type.link');
    }

    public function description(): string
    {
        return __('courses.type.link_about');
    }

    public function facts(array $itemIds): array
    {
        $facts = [];

        foreach (ContentLink::query()->whereKey($itemIds)->get() as $link) {
            $facts[$link->id] = new ActivityFactsData(host: $link->host(), target: $link->open_in);
        }

        return $facts;
    }

    public function url(int $itemId): string
    {
        return route('content.links.show', $itemId, false);
    }

    public function editUrl(int $itemId): string
    {
        return route('content.links.edit', $itemId, false);
    }

    public function createUrl(int $sectionId): string
    {
        return route('content.links.create', $sectionId, false);
    }

    public function duplicate(int $fromItemId, int $toItemId, array $fileIds): void
    {
        $link = ContentLink::query()->findOrFail($fromItemId);

        ContentLink::query()->create(['id' => $toItemId, 'url' => $link->url, 'open_in' => $link->open_in]);
    }

    public function purge(array $itemIds): void {}
}
