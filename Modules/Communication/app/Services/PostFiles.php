<?php

declare(strict_types=1);

namespace Modules\Communication\Services;

use Modules\Communication\Models\DiscussionPost;
use Modules\Communication\Models\DiscussionPostFile;
use Modules\Courses\Contracts\CourseAccess;
use Modules\Courses\Data\ItemAccessData;
use Modules\Files\Contracts\GrantsFileAccess;
use Modules\Files\Data\FileData;

/**
 * The files on posts. Whoever may read the post may open them.
 */
final readonly class PostFiles implements GrantsFileAccess
{
    private const string TABLE = 'discussion_post_files';

    public function __construct(
        private AttachedFiles $files,
        private CourseAccess $access,
    ) {}

    /**
     * @param  list<string>  $fileIds
     */
    public function sync(int $postId, array $fileIds, int $userId): void
    {
        $current = DiscussionPostFile::query()->fileIdsOf([$postId])[$postId];
        $kept = $this->files->replace($fileIds, $current, self::TABLE, $userId);

        DiscussionPostFile::query()->upsert(
            array_map(fn (string $id, int $position): array => ['file_id' => $id, 'post_id' => $postId, 'position' => $position], $kept, array_keys($kept)),
            ['file_id'],
            ['position'],
        );
    }

    /**
     * @param  list<int>  $postIds
     * @return array<int, list<FileData>> keyed by post id, with an entry for every id
     */
    public function of(array $postIds): array
    {
        return $this->files->describe(DiscussionPostFile::query()->fileIdsOf($postIds));
    }

    public function linkedAs(): string
    {
        return self::TABLE;
    }

    public function canOpen(string $fileId, int $userId): bool
    {
        $link = DiscussionPostFile::query()->find($fileId);
        $post = $link instanceof DiscussionPostFile ? DiscussionPost::query()->readable()->with('thread')->find($link->post_id) : null;

        return $post instanceof DiscussionPost
            && $post->thread->deleted_at === null
            && $this->access->item($post->thread->board_id, $userId) instanceof ItemAccessData;
    }
}
