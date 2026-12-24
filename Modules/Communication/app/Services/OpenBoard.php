<?php

declare(strict_types=1);

namespace Modules\Communication\Services;

use Modules\Communication\Enums\BoardMode;
use Modules\Communication\Models\DiscussionBoard;
use Modules\Communication\Models\DiscussionPost;
use Modules\Communication\Models\DiscussionThread;
use Modules\Courses\Data\ContentItemData;
use Modules\Courses\Data\CourseAccessData;
use Modules\Users\Enums\Ability;

/**
 * A discussion that a person may open, and what they may do in it.
 */
final readonly class OpenBoard
{
    public function __construct(
        public DiscussionBoard $board,
        public ContentItemData $item,
        public CourseAccessData $course,
        public int $userId,
    ) {}

    public function canModerate(): bool
    {
        return $this->course->can(Ability::ModerateDiscussions);
    }

    public function canStartThread(): bool
    {
        return $this->course->can(Ability::ParticipateInDiscussions)
            && ($this->board->mode === BoardMode::Open || $this->canModerate());
    }

    public function canReply(DiscussionThread $thread): bool
    {
        return $this->course->can(Ability::ParticipateInDiscussions)
            && ($thread->locked_at === null || $this->canModerate());
    }

    /**
     * Students correct their own posts for a while. Teachers and assistants always correct their own, and nobody
     * changes what someone else wrote.
     */
    public function canEdit(DiscussionThread $thread, DiscussionPost $post): bool
    {
        return $post->author_id === $this->userId
            && $post->removed_at === null
            && $this->canReply($thread)
            && ($this->canModerate() || $post->created_at->addMinutes(config()->integer('communication.edit_minutes'))->isFuture());
    }

    /**
     * @param  bool  $hasReplies  whether somebody answered this post
     */
    public function canDelete(DiscussionThread $thread, DiscussionPost $post, bool $hasReplies): bool
    {
        return $post->removed_at === null
            && ($this->canModerate() || (! $hasReplies && $this->canEdit($thread, $post)));
    }
}
