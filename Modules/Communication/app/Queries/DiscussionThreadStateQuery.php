<?php

declare(strict_types=1);

namespace Modules\Communication\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Communication\Models\DiscussionThreadState;

/**
 * @extends Builder<DiscussionThreadState>
 */
final class DiscussionThreadStateQuery extends Builder
{
    public function of(int $userId, int $threadId): self
    {
        return $this->where('user_id', $userId)->where('thread_id', $threadId);
    }
}
