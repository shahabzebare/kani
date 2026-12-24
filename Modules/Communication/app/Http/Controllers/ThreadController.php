<?php

declare(strict_types=1);

namespace Modules\Communication\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Communication\Actions\SetThreadFollowed;
use Modules\Communication\Actions\SetThreadLocked;
use Modules\Communication\Actions\SetThreadPinned;
use Modules\Communication\Actions\StartThread;
use Modules\Communication\Data\NewThreadData;
use Modules\Communication\Enums\Follow;
use Modules\Communication\Services\AttachedFiles;
use Modules\Communication\Services\OpenBoard;
use Modules\Communication\Services\OpenDiscussions;
use Modules\Communication\Services\ReadingState;
use Modules\Communication\Services\ThreadPage;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Courses\Data\PageLinksData;

/**
 * Topics in a discussion.
 */
final readonly class ThreadController
{
    public function __construct(
        private AttachedFiles $files,
        private CourseHeader $header,
        private OpenDiscussions $discussions,
    ) {}

    public function show(int $thread, Request $request, ThreadPage $threadPage, ReadingState $reading): Response
    {
        $open = $this->discussions->thread($thread);
        $state = $reading->of($thread, $open->in->userId);
        $shown = $threadPage->of($open, $state, $request->has('page') ? max(1, $request->integer('page')) : null);

        // A page that is only loaded ahead hasn't been read.
        if (! $request->prefetch()) {
            $reading->read($thread, $open->in->userId, $shown['readUntil']);
        }

        return Inertia::render('Communication::Topic', [
            'course' => $this->header->of($open->in->course),
            'board' => ['title' => $open->in->item->title, 'url' => route('discussions.show', $open->in->item->id, false)],
            'topic' => [
                'id' => $thread,
                'title' => $open->thread->title,
                'isPinned' => $open->thread->pinned_at !== null,
                'isLocked' => $open->thread->locked_at !== null,
                'isFollowed' => $state?->follow === Follow::Following,
            ],
            'opening' => $shown['opening'],
            'replies' => $shown['replies'],
            'pages' => new PageLinksData($shown['page'], ThreadPage::PER_PAGE, $shown['total']),
            'canReply' => $open->in->canReply($open->thread),
            'canModerate' => $open->in->canModerate(),
            'maxFileBytes' => $this->files->maxBytes(),
        ]);
    }

    public function create(int $item): Response
    {
        $open = $this->openToStart($item);

        return Inertia::render('Communication::TopicForm', [
            'course' => $this->header->of($open->course),
            'board' => ['title' => $open->item->title, 'url' => route('discussions.show', $item, false)],
            'action' => route('threads.store', $item, false),
            'maxFileBytes' => $this->files->maxBytes(),
        ]);
    }

    public function store(int $item, NewThreadData $form, StartThread $startThread): RedirectResponse
    {
        $open = $this->openToStart($item);
        $thread = $startThread->handle($item, $open->userId, $form);
        Inertia::flash('toast', __('discussions.posted'));

        return to_route('threads.show', $thread->id);
    }

    public function pin(int $thread, Request $request, SetThreadPinned $setPinned): RedirectResponse
    {
        $setPinned->handle($this->discussions->threadToModerate($thread)->thread, $request->boolean('pinned'));

        return back();
    }

    public function lock(int $thread, Request $request, SetThreadLocked $setLocked): RedirectResponse
    {
        $setLocked->handle($this->discussions->threadToModerate($thread)->thread, $request->boolean('locked'));

        return back();
    }

    public function follow(int $thread, Request $request, SetThreadFollowed $setFollowed): RedirectResponse
    {
        $open = $this->discussions->thread($thread);
        $setFollowed->handle($thread, $open->in->userId, $request->boolean('followed'));

        return back();
    }

    private function openToStart(int $item): OpenBoard
    {
        $open = $this->discussions->board($item);
        abort_unless($open->canStartThread(), 403);

        return $open;
    }
}
