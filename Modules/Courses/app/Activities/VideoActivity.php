<?php

declare(strict_types=1);

namespace Modules\Courses\Activities;

use Modules\Courses\Contracts\ActivityType;
use Modules\Courses\Enums\ActivityGroup;
use Modules\Courses\Models\ContentVideo;

final readonly class VideoActivity implements ActivityType
{
    public function key(): string
    {
        return 'video';
    }

    public function group(): ActivityGroup
    {
        return ActivityGroup::Resource;
    }

    public function icon(): string
    {
        return 'video';
    }

    public function label(): string
    {
        return __('courses.type.video');
    }

    public function description(): string
    {
        return __('courses.type.video_about');
    }

    public function facts(array $itemIds): array
    {
        return [];
    }

    public function url(int $itemId): string
    {
        return route('content.videos.show', $itemId, false);
    }

    public function editUrl(int $itemId): string
    {
        return route('content.videos.edit', $itemId, false);
    }

    public function createUrl(int $sectionId): string
    {
        return route('content.videos.create', $sectionId, false);
    }

    public function duplicate(int $fromItemId, int $toItemId, array $fileIds): void
    {
        $video = ContentVideo::query()->findOrFail($fromItemId);

        ContentVideo::query()->create([
            'id' => $toItemId,
            'provider' => $video->provider,
            'provider_video_id' => $video->provider_video_id,
            'start_seconds' => $video->start_seconds,
            'source_url' => $video->source_url,
        ]);
    }

    public function purge(array $itemIds): void {}
}
