<?php

declare(strict_types=1);

namespace Modules\Communication\Activities;

use Modules\Communication\Actions\PurgeBoards;
use Modules\Communication\Models\DiscussionBoard;
use Modules\Courses\Contracts\ActivityType;
use Modules\Courses\Enums\ActivityGroup;

final readonly class DiscussionActivity implements ActivityType
{
    public function __construct(private PurgeBoards $purgeBoards) {}

    public function key(): string
    {
        return 'discussion';
    }

    public function group(): ActivityGroup
    {
        return ActivityGroup::Activity;
    }

    public function icon(): string
    {
        return 'message';
    }

    public function label(): string
    {
        return __('discussions.type.label');
    }

    public function description(): string
    {
        return __('discussions.type.about');
    }

    public function facts(array $itemIds): array
    {
        return [];
    }

    public function url(int $itemId): string
    {
        return route('discussions.show', $itemId, false);
    }

    public function editUrl(int $itemId): string
    {
        return route('discussions.edit', $itemId, false);
    }

    public function createUrl(int $sectionId): string
    {
        return route('discussions.create', $sectionId, false);
    }

    /**
     * Copies who may start topics, never what people wrote.
     */
    public function duplicate(int $fromItemId, int $toItemId, array $fileIds): void
    {
        DiscussionBoard::query()->create(['id' => $toItemId, 'mode' => DiscussionBoard::query()->findOrFail($fromItemId)->mode]);
    }

    public function purge(array $itemIds): void
    {
        $this->purgeBoards->handle($itemIds);
    }
}
