<?php

declare(strict_types=1);

namespace Modules\Courses\Activities;

use Modules\Courses\Contracts\ActivityType;
use Modules\Courses\Enums\ActivityGroup;
use Modules\Courses\Models\ContentPage;

final readonly class PageActivity implements ActivityType
{
    public function key(): string
    {
        return 'page';
    }

    public function group(): ActivityGroup
    {
        return ActivityGroup::Resource;
    }

    public function icon(): string
    {
        return 'page';
    }

    public function label(): string
    {
        return __('courses.type.page');
    }

    public function description(): string
    {
        return __('courses.type.page_about');
    }

    public function facts(array $itemIds): array
    {
        return [];
    }

    public function url(int $itemId): string
    {
        return route('content.pages.show', $itemId, false);
    }

    public function editUrl(int $itemId): string
    {
        return route('content.pages.edit', $itemId, false);
    }

    public function createUrl(int $sectionId): string
    {
        return route('content.pages.create', $sectionId, false);
    }

    public function duplicate(int $fromItemId, int $toItemId, array $fileIds): void
    {
        $page = ContentPage::query()->findOrFail($fromItemId);

        ContentPage::query()->create([
            'id' => $toItemId,
            'body' => strtr($page->body, $fileIds),
            'show_last_modified' => $page->show_last_modified,
        ]);
    }

    public function purge(array $itemIds): void {}
}
