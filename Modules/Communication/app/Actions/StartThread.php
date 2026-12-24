<?php

declare(strict_types=1);

namespace Modules\Communication\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Communication\Data\NewThreadData;
use Modules\Communication\Models\DiscussionThread;
use Modules\Communication\Services\WritePost;

final readonly class StartThread
{
    public function __construct(private WritePost $writePost) {}

    public function handle(int $boardId, int $userId, NewThreadData $form): DiscussionThread
    {
        return DB::transaction(function () use ($boardId, $userId, $form): DiscussionThread {
            $thread = DiscussionThread::query()->create([
                'board_id' => $boardId,
                'author_id' => $userId,
                'title' => $form->title,
                'last_post_at' => now(),
            ]);
            $this->writePost->write($thread->id, null, $userId, $form->body, $form->fileIds);

            return $thread;
        });
    }
}
