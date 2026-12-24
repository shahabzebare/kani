<?php

declare(strict_types=1);

namespace Modules\Communication\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Communication\Models\DiscussionThread;

/**
 * @extends Builder<DiscussionThread>
 */
final class DiscussionThreadQuery extends Builder
{
    public function notDeleted(): self
    {
        return $this->whereNull('deleted_at');
    }

    /**
     * Pinned topics first, then the one with the newest post. The index discussion_threads_list has this order.
     */
    public function inListOrder(): self
    {
        return $this->orderByRaw('(pinned_at is not null) desc')->latest('last_post_at')->latest('id');
    }
}
