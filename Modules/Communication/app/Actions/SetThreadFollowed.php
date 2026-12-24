<?php

declare(strict_types=1);

namespace Modules\Communication\Actions;

use Modules\Communication\Enums\Follow;
use Modules\Communication\Models\DiscussionThreadState;

final readonly class SetThreadFollowed
{
    public function handle(int $threadId, int $userId, bool $followed): void
    {
        DiscussionThreadState::query()->upsert(
            ['thread_id' => $threadId, 'user_id' => $userId, 'follow' => ($followed ? Follow::Following : Follow::Muted)->value, 'followed_at' => now()],
            ['user_id', 'thread_id'],
            ['follow', 'followed_at'],
        );
    }
}
