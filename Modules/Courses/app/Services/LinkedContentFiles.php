<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Illuminate\Support\Facades\DB;
use Modules\Courses\Contracts\ContentFiles;
use Modules\Courses\Contracts\CourseAccess;
use Modules\Courses\Data\ItemAccessData;
use Modules\Courses\Enums\FilePurpose;
use Modules\Courses\Models\ContentItemFile;
use Modules\Files\Contracts\FileLibrary;
use Modules\Files\Contracts\GrantsFileAccess;

final readonly class LinkedContentFiles implements ContentFiles, GrantsFileAccess
{
    private const string TABLE = 'content_item_files';

    public function __construct(
        private FileLibrary $files,
        private CourseAccess $access,
    ) {}

    public function sync(int $itemId, FilePurpose $purpose, array $fileIds, int $userId): void
    {
        DB::transaction(function () use ($itemId, $purpose, $fileIds, $userId): void {
            $fileIds = array_values(array_unique($fileIds));
            $current = ContentItemFile::query()->ofItems([$itemId])->for($purpose)->fileIds();

            $this->files->delete(array_values(array_diff($current, $fileIds)));
            $this->files->attach(array_values(array_diff($fileIds, $current)), self::TABLE, $userId);

            ContentItemFile::query()->upsert(
                array_map(fn (string $id, int $position): array => [
                    'file_id' => $id,
                    'content_item_id' => $itemId,
                    'purpose' => $purpose->value,
                    'position' => $position,
                ], $fileIds, array_keys($fileIds)),
                ['file_id'],
                ['position'],
            );
        });
    }

    public function ofItems(array $itemIds, FilePurpose $purpose): array
    {
        $links = ContentItemFile::query()->ofItems($itemIds)->for($purpose)->get();
        $files = $this->files->findMany(array_values(array_map(fn (ContentItemFile $link): string => $link->file_id, $links->all())));
        $found = array_fill_keys($itemIds, []);

        foreach ($links as $link) {
            $found[$link->content_item_id][] = $files[$link->file_id];
        }

        return $found;
    }

    public function linkedAs(): string
    {
        return self::TABLE;
    }

    public function canOpen(string $fileId, int $userId): bool
    {
        $link = ContentItemFile::query()->find($fileId);

        return $link instanceof ContentItemFile && $this->access->item($link->content_item_id, $userId) instanceof ItemAccessData;
    }
}
