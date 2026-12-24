<?php

declare(strict_types=1);

namespace Modules\Communication\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Modules\Communication\Actions\DeletePost;
use Modules\Communication\Actions\EditPost;
use Modules\Communication\Actions\ReplyToThread;
use Modules\Communication\Data\PostChangeData;
use Modules\Communication\Data\ReplyData;
use Modules\Communication\Models\DiscussionPost;
use Modules\Communication\Services\OpenDiscussions;
use Modules\Communication\Services\ThreadPage;

/**
 * Replies, and changes to any post.
 */
final readonly class PostController
{
    public function __construct(private OpenDiscussions $discussions) {}

    public function store(int $thread, ReplyData $form, ReplyToThread $reply): RedirectResponse
    {
        $open = $this->discussions->thread($thread);
        abort_unless($open->in->canReply($open->thread), 403);
        $reply->handle($open, $form);
        Inertia::flash('toast', __('discussions.posted'));

        // The new reply is the last one.
        $replies = DiscussionPost::query()->inThread($thread)->notDeleted()->replies()->count();

        return to_route('threads.show', ['thread' => $thread, 'page' => (int) ceil($replies / ThreadPage::PER_PAGE)]);
    }

    public function update(int $post, PostChangeData $form, EditPost $editPost): RedirectResponse
    {
        $found = $this->find($post);
        $open = $this->discussions->thread($found->thread_id);
        abort_unless($open->in->canEdit($open->thread, $found), 403, __('discussions.too_late'));
        $editPost->handle($found, $form);

        return back();
    }

    public function destroy(int $post, DeletePost $deletePost): RedirectResponse
    {
        $found = $this->find($post);
        $open = $this->discussions->thread($found->thread_id);
        $deletePost->handle($open, $found);
        Inertia::flash('toast', __('discussions.deleted'));

        return $found->parent_id === null ? to_route('discussions.show', $open->thread->board_id) : back();
    }

    private function find(int $post): DiscussionPost
    {
        return DiscussionPost::query()->notDeleted()->findOrFail($post);
    }
}
