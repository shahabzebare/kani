<?php

declare(strict_types=1);

namespace Modules\Communication\Actions;

use Modules\Communication\Models\DiscussionThread;

/**
 * In a locked topic only teachers and assistants can write.
 */
final readonly class SetThreadLocked
{
    public function handle(DiscussionThread $thread, bool $locked): void
    {
        $thread->update(['locked_at' => $locked ? now() : null]);
    }
}
