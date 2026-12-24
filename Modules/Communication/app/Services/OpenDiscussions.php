<?php

declare(strict_types=1);

namespace Modules\Communication\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Modules\Communication\Models\DiscussionBoard;
use Modules\Communication\Models\DiscussionThread;
use Modules\Courses\Contracts\CourseAccess;
use Modules\Courses\Data\ItemAccessData;
use Modules\Users\Contracts\CurrentUser;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Finds what an address points to, for the signed-in person. Answers 404 for what they may not know about.
 */
final readonly class OpenDiscussions
{
    public function __construct(
        private CurrentUser $user,
        private CourseAccess $access,
    ) {}

    public function board(int $itemId): OpenBoard
    {
        $found = $this->access->item($itemId, $this->user->id());

        throw_unless($found instanceof ItemAccessData && $found->item->type === 'discussion', NotFoundHttpException::class);

        return new OpenBoard(DiscussionBoard::query()->findOrFail($itemId), $found->item, $found->course, $this->user->id());
    }

    public function thread(int $threadId): OpenThread
    {
        $thread = DiscussionThread::query()->notDeleted()->findOrFail($threadId);

        return new OpenThread($thread, $this->board($thread->board_id));
    }

    public function threadToModerate(int $threadId): OpenThread
    {
        $open = $this->thread($threadId);

        throw_unless($open->in->canModerate(), AuthorizationException::class);

        return $open;
    }
}
