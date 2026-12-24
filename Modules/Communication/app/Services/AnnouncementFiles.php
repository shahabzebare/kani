<?php

declare(strict_types=1);

namespace Modules\Communication\Services;

use Modules\Communication\Models\AnnouncementFile;
use Modules\Files\Contracts\GrantsFileAccess;
use Modules\Files\Data\FileData;

/**
 * The files on announcements. Whoever may read the announcement may open them.
 */
final readonly class AnnouncementFiles implements GrantsFileAccess
{
    private const string TABLE = 'announcement_files';

    public function __construct(
        private AttachedFiles $files,
        private AnnouncementAccess $access,
    ) {}

    /**
     * @param  list<string>  $fileIds
     */
    public function sync(int $announcementId, array $fileIds, int $userId): void
    {
        $current = AnnouncementFile::query()->fileIdsOf([$announcementId])[$announcementId];
        $kept = $this->files->replace($fileIds, $current, self::TABLE, $userId);

        AnnouncementFile::query()->upsert(
            array_map(fn (string $id, int $position): array => ['file_id' => $id, 'announcement_id' => $announcementId, 'position' => $position], $kept, array_keys($kept)),
            ['file_id'],
            ['position'],
        );
    }

    /**
     * @return list<FileData>
     */
    public function of(int $announcementId): array
    {
        return $this->files->describe(AnnouncementFile::query()->fileIdsOf([$announcementId]))[$announcementId];
    }

    public function linkedAs(): string
    {
        return self::TABLE;
    }

    public function canOpen(string $fileId, int $userId): bool
    {
        $link = AnnouncementFile::query()->find($fileId);

        return $link instanceof AnnouncementFile && $this->access->open($link->announcement_id, $userId) instanceof OpenAnnouncement;
    }
}
