<?php

declare(strict_types=1);

namespace Modules\Communication\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Modules\Communication\Enums\Follow;
use Modules\Communication\Models\DiscussionThreadState;

/**
 * What a person has read in a topic, and whether they follow it.
 */
final readonly class ReadingState
{
    public function of(int $threadId, int $userId): ?DiscussionThreadState
    {
        return DiscussionThreadState::query()->of($userId, $threadId)->first();
    }

    public function read(int $threadId, int $userId, CarbonImmutable $until): void
    {
        // An older page must not make newer posts new again.
        DiscussionThreadState::query()->upsert(
            ['thread_id' => $threadId, 'user_id' => $userId, 'last_read_at' => $until],
            ['user_id', 'thread_id'],
            ['last_read_at' => DB::raw('greatest(discussion_thread_states.last_read_at, excluded.last_read_at)')],
        );
    }

    /**
     * Follows a topic somebody has written in, unless they made a choice about it before.
     */
    public function follow(int $threadId, int $userId, CarbonImmutable $at): void
    {
        DiscussionThreadState::query()->upsert(
            ['thread_id' => $threadId, 'user_id' => $userId, 'follow' => Follow::Following->value, 'followed_at' => $at],
            ['user_id', 'thread_id'],
            [
                'follow' => DB::raw('coalesce(discussion_thread_states.follow, excluded.follow)'),
                'followed_at' => DB::raw('coalesce(discussion_thread_states.followed_at, excluded.followed_at)'),
            ],
        );
    }
}
