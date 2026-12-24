<?php

declare(strict_types=1);

namespace Modules\Communication\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Communication\Models\DiscussionPost;
use Modules\Communication\ReadModels\PostFollowers;
use Modules\Communication\Services\WrittenText;
use Modules\Courses\Contracts\CourseContents;
use Modules\Courses\Data\ContentItemData;
use Modules\Notifications\Contracts\Notifier;
use Modules\Notifications\Data\NotificationData;

/**
 * Tells people about posts whose waiting time is over, with the text as it is now.
 */
final readonly class NotifyAboutPosts
{
    public function __construct(
        private CourseContents $contents,
        private PostFollowers $followers,
        private Notifier $notifier,
        private WrittenText $text,
    ) {}

    public function handle(): void
    {
        foreach (DiscussionPost::query()->notDeleted()->with('thread')->whereNull('notified_at')->where('notify_at', '<=', now())->lazyById() as $post) {
            // Together, so that a post is never marked as sent when it wasn't.
            DB::transaction(function () use ($post): void {
                $this->tell($post);
                $post->update(['notified_at' => now()]);
            });
        }
    }

    private function tell(DiscussionPost $post): void
    {
        $boardId = $post->thread->board_id;
        $item = $this->contents->findMany([$boardId])[$boardId] ?? null;

        if ($post->removed_at !== null || $post->thread->deleted_at !== null || ! $item instanceof ContentItemData) {
            return;
        }

        $this->notifier->send(new NotificationData(
            type: $post->parent_id === null ? 'discussion.topic_started' : 'discussion.reply_posted',
            key: "post:{$post->id}",
            route: 'threads.show',
            routeParams: ['thread' => $post->thread_id],
            params: ['topic' => $post->thread->title],
            actorId: $post->author_id,
            courseId: $item->courseId,
            contentItemId: $boardId,
            subjectId: $post->id,
            excerpt: $this->text->excerpt($post->body_text),
        ), $this->followers->of($post));
    }
}
