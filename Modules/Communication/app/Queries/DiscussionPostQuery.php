<?php

declare(strict_types=1);

namespace Modules\Communication\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Communication\Models\DiscussionPost;

/**
 * @extends Builder<DiscussionPost>
 */
final class DiscussionPostQuery extends Builder
{
    /**
     * Posts that readers see, or see a note in place of.
     */
    public function notDeleted(): self
    {
        return $this->whereNull('deleted_at');
    }

    public function readable(): self
    {
        return $this->notDeleted()->whereNull('removed_at');
    }

    public function replies(): self
    {
        return $this->whereNotNull('parent_id');
    }

    public function inThread(int $threadId): self
    {
        return $this->where('thread_id', $threadId);
    }

    public function inOrder(): self
    {
        return $this->oldest('created_at')->oldest('id');
    }
}
