<?php

declare(strict_types=1);

namespace Modules\Communication\Actions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Modules\Communication\Models\DiscussionPost;
use Modules\Communication\Models\DiscussionThread;
use Modules\Communication\Services\OpenThread;
use Modules\Communication\Services\ThreadTotals;

/**
 * Takes a post away from its readers. The row stays, so that a teacher can still find out what was written.
 */
final readonly class DeletePost
{
    public function __construct(private ThreadTotals $totals) {}

    /**
     * The first post takes the whole topic with it.
     */
    public function handle(OpenThread $open, DiscussionPost $post): void
    {
        DB::transaction(function () use ($open, $post): void {
            // Locked, because somebody may be answering the post at this moment.
            $thread = DiscussionThread::query()->notDeleted()->lockForUpdate()->findOrFail($post->thread_id);
            $hasReplies = DiscussionPost::query()->notDeleted()->where('parent_id', $post->id)->exists();

            throw_unless($open->in->canDelete($thread, $post, $hasReplies), AuthorizationException::class);

            if ($post->parent_id === null) {
                $thread->update(['deleted_at' => now(), 'deleted_by' => $open->in->userId]);

                return;
            }

            // A post that others see or answered leaves a note, so that the conversation still makes sense.
            $post->update($hasReplies || $post->author_id !== $open->in->userId
                ? ['removed_at' => now(), 'removed_by' => $open->in->userId]
                : ['deleted_at' => now()]);
            $this->totals->refresh($thread->id);
        });
    }
}
