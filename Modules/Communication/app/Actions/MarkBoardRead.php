<?php

declare(strict_types=1);

namespace Modules\Communication\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Communication\Models\DiscussionThread;
use Modules\Communication\Models\DiscussionThreadState;

/**
 * Marks every topic of a discussion as read, in one statement.
 */
final readonly class MarkBoardRead
{
    public function handle(int $boardId, int $userId): void
    {
        $recent = DiscussionThread::query()->notDeleted()
            ->where('board_id', $boardId)
            // Older posts are never new, so they need no row.
            ->where('last_post_at', '>', now()->subDays(config()->integer('communication.new_for_days')))
            ->selectRaw('?::bigint, id, last_post_at', [$userId]);

        DB::transaction(function () use ($recent, $userId): void {
            $known = DiscussionThreadState::query()->where('user_id', $userId)->whereIn('thread_id', $recent->clone()->select('id'));

            $known->update(['last_read_at' => now()]);
            DiscussionThreadState::query()->insertOrIgnoreUsing(['user_id', 'thread_id', 'last_read_at'], $recent);
        });
    }
}
