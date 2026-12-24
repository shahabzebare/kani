<?php

declare(strict_types=1);

namespace Modules\Communication\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Communication\Actions\MarkBoardRead;
use Modules\Communication\Actions\SaveBoard;
use Modules\Communication\Data\BoardFormData;
use Modules\Communication\Enums\BoardMode;
use Modules\Communication\ReadModels\CourseBoards;
use Modules\Communication\Services\OpenBoard;
use Modules\Communication\Services\OpenDiscussions;
use Modules\Communication\Services\ThreadList;
use Modules\Courses\Contracts\CourseAccess;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Data\PageLinksData;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final readonly class BoardController
{
    public function __construct(
        private CourseAccess $access,
        private CourseHeader $header,
        private CurrentUser $user,
        private OpenDiscussions $discussions,
    ) {}

    /**
     * Every discussion of a course.
     */
    public function index(int $course, CourseBoards $boards): Response
    {
        $found = $this->access->course($course, $this->user->id()) ?? throw new NotFoundHttpException;

        return Inertia::render('Communication::Discussions', [
            'course' => $this->header->of($found),
            'boards' => $boards->of($found, $this->user->id()),
            'canAdd' => $found->can(Ability::EditCourseContent),
        ]);
    }

    public function show(int $item, Request $request, ThreadList $threads): Response
    {
        $open = $this->discussions->board($item);
        $page = max(1, $request->integer('page', 1));
        $shown = $threads->page($item, $open->userId, $page);

        return Inertia::render('Communication::Board', [
            'course' => $this->header->of($open->course),
            'item' => $open->item,
            'mode' => $open->board->mode,
            'topics' => $shown['rows'],
            'pages' => new PageLinksData($page, ThreadList::PER_PAGE, $shown['total']),
            'canStart' => $open->canStartThread(),
            'editUrl' => $open->course->can(Ability::EditCourseContent) ? route('discussions.edit', $item, false) : null,
        ]);
    }

    public function create(int $section): Response
    {
        return Inertia::render('Communication::BoardForm', [
            'course' => $this->header->of($this->courseOfSection($section)),
            'item' => null,
            'mode' => BoardMode::Open,
            'action' => route('discussions.store', $section, false),
        ]);
    }

    public function store(int $section, BoardFormData $form, SaveBoard $saveBoard): RedirectResponse
    {
        $this->courseOfSection($section);

        return $this->saved($saveBoard->handle($form, $this->user->id(), $section));
    }

    public function edit(int $item): Response
    {
        $open = $this->openToEdit($item);

        return Inertia::render('Communication::BoardForm', [
            'course' => $this->header->of($open->course),
            'item' => $open->item,
            'mode' => $open->board->mode,
            'action' => route('discussions.update', $item, false),
        ]);
    }

    public function update(int $item, BoardFormData $form, SaveBoard $saveBoard): RedirectResponse
    {
        return $this->saved($saveBoard->handle($form, $this->user->id(), $this->openToEdit($item)->item->sectionId, $item));
    }

    public function read(int $item, MarkBoardRead $markRead): RedirectResponse
    {
        $markRead->handle($this->discussions->board($item)->board->id, $this->user->id());

        return to_route('discussions.show', $item);
    }

    private function openToEdit(int $item): OpenBoard
    {
        $open = $this->discussions->board($item);
        $open->course->authorize(Ability::EditCourseContent);

        return $open;
    }

    private function courseOfSection(int $section): CourseAccessData
    {
        $course = $this->access->section($section, $this->user->id()) ?? throw new NotFoundHttpException;
        $course->authorize(Ability::EditCourseContent);

        return $course;
    }

    private function saved(int $item): RedirectResponse
    {
        Inertia::flash('toast', __('discussions.saved'));

        return to_route('discussions.show', $item);
    }
}
