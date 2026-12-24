<?php

declare(strict_types=1);

namespace Modules\Communication\Actions;

use Modules\Communication\Models\DiscussionThread;

final readonly class SetThreadPinned
{
    public function handle(DiscussionThread $thread, bool $pinned): void
    {
        $thread->update(['pinned_at' => $pinned ? now() : null]);
    }
}
