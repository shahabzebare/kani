<?php

declare(strict_types=1);

namespace Modules\Courses\Activities;

use Modules\Courses\Contracts\ActivityType;
use Modules\Courses\Contracts\ContentFiles;
use Modules\Courses\Data\ActivityFactsData;
use Modules\Courses\Enums\ActivityGroup;
use Modules\Courses\Enums\FilePurpose;

final readonly class FileActivity implements ActivityType
{
    public function __construct(private ContentFiles $files) {}

    public function key(): string
    {
        return 'file';
    }

    public function group(): ActivityGroup
    {
        return ActivityGroup::Resource;
    }

    public function icon(): string
    {
        return 'file';
    }

    public function label(): string
    {
        return __('courses.type.file');
    }

    public function description(): string
    {
        return __('courses.type.file_about');
    }

    public function facts(array $itemIds): array
    {
        $facts = [];

        foreach ($this->files->ofItems($itemIds, FilePurpose::Main) as $itemId => $files) {
            foreach ($files as $file) {
                $facts[$itemId] = new ActivityFactsData(
                    fileType: mb_strtoupper(pathinfo($file->name, PATHINFO_EXTENSION)),
                    sizeBytes: $file->sizeBytes,
                );
            }
        }

        return $facts;
    }

    public function url(int $itemId): string
    {
        return route('content.files.show', $itemId, false);
    }

    public function editUrl(int $itemId): string
    {
        return route('content.files.edit', $itemId, false);
    }

    public function createUrl(int $sectionId): string
    {
        return route('content.files.create', $sectionId, false);
    }

    public function duplicate(int $fromItemId, int $toItemId, array $fileIds): void {}

    public function purge(array $itemIds): void {}
}
