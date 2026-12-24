<?php

declare(strict_types=1);

namespace Modules\Communication\Actions;

use Illuminate\Support\Collection;
use Modules\Communication\Models\DiscussionPost;
use Modules\Communication\Models\DiscussionPostFile;
use Modules\Communication\Models\DiscussionThread;
use Modules\Files\Contracts\FileLibrary;

/**
 * Deletes the files of discussions that are about to be deleted for good. Topics and posts go with the board.
 */
final readonly class PurgeBoards
{
    public function __construct(private FileLibrary $files) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): void
    {
        $threads = DiscussionThread::query()->whereIntegerInRaw('board_id', $ids)->select('id');
        $posts = DiscussionPost::query()->whereIn('thread_id', $threads)->select('id');

        DiscussionPostFile::query()->whereIn('post_id', $posts)->chunkById(500, function (Collection $files): void {
            $this->files->delete(array_values(array_map(fn (DiscussionPostFile $file): string => $file->file_id, $files->all())));
        }, 'file_id');
    }
}
