<?php

declare(strict_types=1);

namespace Modules\Communication\Services;

use Modules\Communication\Data\ThreadRowData;
use Modules\Communication\Models\DiscussionThread;
use Modules\Communication\ReadModels\NewPosts;
use Modules\Users\Contracts\UserDirectory;

/**
 * One page of the topics in a discussion.
 */
final readonly class ThreadList
{
    public const int PER_PAGE = 25;

    public function __construct(
        private NewPosts $newPosts,
        private UserDirectory $users,
    ) {}

    /**
     * @return array{rows: list<ThreadRowData>, total: int}
     */
    public function page(int $boardId, int $userId, int $page): array
    {
        $query = DiscussionThread::query()->notDeleted()->where('board_id', $boardId);
        $total = $query->count();
        $threads = array_values($query->inListOrder()->forPage($page, self::PER_PAGE)->get()->all());

        $new = $this->newPosts->inThreads(array_map(fn (DiscussionThread $thread): int => $thread->id, $threads), $userId);
        $people = $this->users->findMany(array_values(array_unique(array_merge(...array_map(
            fn (DiscussionThread $thread): array => [$thread->author_id, $thread->last_post_user_id ?? $thread->author_id],
            $threads,
        )))));

        return [
            'total' => $total,
            'rows' => array_map(fn (DiscussionThread $thread): ThreadRowData => new ThreadRowData(
                id: $thread->id,
                title: $thread->title,
                author: $people[$thread->author_id] ?? null,
                replies: $thread->reply_count,
                newPosts: $new[$thread->id] ?? 0,
                lastPostAt: $thread->last_post_at,
                lastPostBy: $people[$thread->last_post_user_id ?? 0] ?? null,
                isPinned: $thread->pinned_at !== null,
                isLocked: $thread->locked_at !== null,
                url: route('threads.show', $thread->id, false),
            ), $threads),
        ];
    }
}
