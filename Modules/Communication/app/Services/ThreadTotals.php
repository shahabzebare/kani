<?php

declare(strict_types=1);

namespace Modules\Communication\Services;

use Illuminate\Support\Facades\DB;
use Modules\Communication\Models\DiscussionThread;

/**
 * Keeps the number of replies and the last post beside the topic, so that the list doesn't count.
 */
final readonly class ThreadTotals
{
    /**
     * Call it in the transaction that changed the posts, with the topic's row locked.
     */
    public function refresh(int $threadId): void
    {
        $posts = 'from discussion_posts p where p.thread_id = discussion_threads.id and p.deleted_at is null and p.removed_at is null';

        DiscussionThread::query()->whereKey($threadId)->update([
            'reply_count' => DB::raw("(select count(*) {$posts} and p.parent_id is not null)"),
            'last_post_at' => DB::raw("coalesce((select max(p.created_at) {$posts}), created_at)"),
            'last_post_user_id' => DB::raw("(select p.author_id {$posts} order by p.created_at desc, p.id desc limit 1)"),
        ]);
    }
}
