<?php

declare(strict_types=1);

namespace Modules\Questions\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Courses\Data\PageLinksData;
use Modules\Questions\Actions\DeleteQuestions;
use Modules\Questions\Actions\MoveQuestions;
use Modules\Questions\Actions\SetQuestionStatus;
use Modules\Questions\Contracts\QuestionBank;
use Modules\Questions\Data\BankFilterData;
use Modules\Questions\Data\SelectedQuestionsData;
use Modules\Questions\Models\Category;
use Modules\Questions\Models\Question;
use Modules\Questions\Services\BankList;
use Modules\Questions\Services\BankVisits;
use Modules\Questions\Services\QuestionBanks;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

final readonly class BankController
{
    public function __construct(
        private CurrentUser $user,
        private BankVisits $visits,
        private QuestionBanks $banks,
    ) {}

    public function index(int $course, BankFilterData $filter, BankList $list, QuestionBank $bank, CourseHeader $header): Response
    {
        $access = $this->visits->read($course);
        $page = $list->page($this->banks->of($course)->id, $filter);

        return Inertia::render('Questions::Index', [
            'course' => $header->of($access),
            'categories' => $bank->categories($course),
            'questions' => $page['rows'],
            'pages' => new PageLinksData($filter->page, BankList::PER_PAGE, $page['total']),
            'filter' => $filter,
            'canChange' => $access->can(Ability::ManageQuestionBank),
        ]);
    }

    /**
     * The same list for a window over another page, such as the quiz editor.
     */
    public function pick(int $course, BankFilterData $filter, BankList $list): JsonResponse
    {
        $this->visits->change($course);

        return response()->json($list->page($this->banks->of($course)->id, $filter));
    }

    public function move(int $course, SelectedQuestionsData $selected, MoveQuestions $moveQuestions): RedirectResponse
    {
        $ids = $this->selected($course, $selected);
        $moveQuestions->handle($ids, Category::query()->ofCourse($course)->findOrFail($selected->categoryId));

        return $this->done(__('questions.moved', ['count' => (string) count($ids)]));
    }

    public function status(int $course, SelectedQuestionsData $selected, SetQuestionStatus $setStatus): RedirectResponse
    {
        $setStatus->handle($this->selected($course, $selected), $selected->status, $this->user->id());

        return $this->done(__('questions.saved'));
    }

    public function destroy(int $course, SelectedQuestionsData $selected, DeleteQuestions $deleteQuestions): RedirectResponse
    {
        $retired = $deleteQuestions->handle($this->selected($course, $selected), $this->user->id());

        return $this->done($retired === 0 ? __('questions.deleted') : __('questions.deleted_or_retired', ['count' => (string) $retired]));
    }

    /**
     * @return list<int> those that really are in this course's bank
     */
    private function selected(int $course, SelectedQuestionsData $selected): array
    {
        $this->visits->change($course);

        return Question::query()->ofCourse($course)->whereKey($selected->ids)->ids();
    }

    private function done(string $toast): RedirectResponse
    {
        Inertia::flash('toast', $toast);

        return back();
    }
}
