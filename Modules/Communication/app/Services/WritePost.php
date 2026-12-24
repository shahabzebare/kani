<?php

declare(strict_types=1);

namespace Modules\Communication\Services;

use Modules\Communication\Models\DiscussionPost;

/**
 * Stores a post with its files, and lets its author follow the topic.
 */
final readonly class WritePost
{
    public function __construct(
        private PostFiles $files,
        private ReadingState $reading,
        private ThreadTotals $totals,
        private WrittenText $text,
    ) {}

    /**
     * @param  list<string>  $fileIds
     */
    public function write(int $threadId, ?int $parentId, int $userId, string $body, array $fileIds): DiscussionPost
    {
        $now = now()->toImmutable();
        $post = DiscussionPost::query()->create([
            'thread_id' => $threadId,
            'parent_id' => $parentId,
            'author_id' => $userId,
            ...$this->text->read($body),
            'notify_at' => $now->addMinutes(config()->integer('communication.notify_after_minutes')),
        ]);

        $this->files->sync($post->id, $fileIds, $userId);
        $this->totals->refresh($threadId);
        $this->reading->follow($threadId, $userId, $now);

        return $post;
    }
}
