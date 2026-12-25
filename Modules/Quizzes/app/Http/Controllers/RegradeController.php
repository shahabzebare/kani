<?php

declare(strict_types=1);

namespace Modules\Quizzes\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Courses\Data\ItemAccessData;
use Modules\Courses\Data\PageLinksData;
use Modules\Quizzes\Actions\CancelRegrade;
use Modules\Quizzes\Actions\ConfirmRegrade;
use Modules\Quizzes\Actions\StartRegrade;
use Modules\Quizzes\Data\RegradeFormData;
use Modules\Quizzes\Data\RegradeQuestionData;
use Modules\Quizzes\Data\RegradeResultData;
use Modules\Quizzes\Data\RegradeRowData;
use Modules\Quizzes\Enums\RegradeStatus;
use Modules\Quizzes\Models\Regrade;
use Modules\Quizzes\Models\RegradeResult;
use Modules\Quizzes\Services\QuizVisits;
use Modules\Quizzes\Services\UsedQuestions;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Data\UserSummaryData;
use Modules\Users\Enums\Ability;

/**
 * Corrects the marks of a quiz after a mistake in a question: choose, look at the numbers, apply.
 */
final readonly class RegradeController
{
    private const int PER_PAGE = 50;

    private const int EARLIER = 20;

    public function __construct(
        private CurrentUser $user,
        private QuizVisits $visits,
        private CourseHeader $header,
        private UserDirectory $users,
    ) {}

    public function create(int $quiz, UsedQuestions $questions): Response
    {
        $access = $this->visits->open($quiz, Ability::RegradeQuizzes);
        $regrades = Regrade::query()->where('quiz_id', $quiz)->inStatus(RegradeStatus::Applied)->orderByDesc('id')->limit(self::EARLIER)->get();
        $names = $this->names(array_values($regrades->all()));

        return Inertia::render('Quizzes::Regrade', [
            'course' => $this->header->of($access->course),
            'item' => $access->item,
            'questions' => array_values(array_filter($questions->describe($quiz, $questions->of($quiz)), fn (RegradeQuestionData $question): bool => $question->answers > 0)),
            'open' => Regrade::query()->openOf($quiz)->value('id'),
            'earlier' => $regrades->map(fn (Regrade $regrade): RegradeRowData => RegradeRowData::of($regrade, $names)),
        ]);
    }

    public function store(int $quiz, RegradeFormData $form, StartRegrade $startRegrade): RedirectResponse
    {
        $this->visits->open($quiz, Ability::RegradeQuizzes);

        return to_route('quizzes.regrades.show', $startRegrade->handle($quiz, $form, $this->user->id()));
    }

    public function show(int $regrade, Request $request): Response
    {
        [$found, $access] = $this->find($regrade);
        $page = max(1, $request->integer('page', 1));
        $results = RegradeResult::query()->where('regrade_id', $regrade);
        $rows = $results->clone()->worstFirst()->forPage($page, self::PER_PAGE)->get();
        $people = $this->users->findMany(array_values($rows->map(fn (RegradeResult $row): int => $row->user_id)->all()));
        $canSeeNumbers = $access->course->can(Ability::ViewMemberIdentity);

        return Inertia::render('Quizzes::RegradePreview', [
            'course' => $this->header->of($access->course),
            'item' => $access->item,
            'regrade' => RegradeRowData::of($found, $this->names([$found])),
            'students' => $rows->map(fn (RegradeResult $row): RegradeResultData => new RegradeResultData(
                userId: $row->user_id,
                name: $people[$row->user_id]->name ?? '',
                studentNumber: $canSeeNumbers ? $people[$row->user_id]->studentNumber ?? null : null,
                oldPoints: $row->old_points,
                newPoints: $row->new_points,
                wasSeen: $row->was_seen,
                isKept: $row->is_kept,
            )),
            'pages' => new PageLinksData($page, self::PER_PAGE, $results->count()),
        ]);
    }

    public function confirm(int $regrade, Request $request, ConfirmRegrade $confirmRegrade): RedirectResponse
    {
        $this->find($regrade);
        $confirmRegrade->handle($regrade, $request->integer('checks'), $this->user->id());

        return to_route('quizzes.regrades.show', $regrade);
    }

    public function destroy(int $regrade, CancelRegrade $cancelRegrade): RedirectResponse
    {
        [$found] = $this->find($regrade);
        $cancelRegrade->handle($regrade);

        return to_route('quizzes.regrade', $found->quiz_id);
    }

    /**
     * @return array{Regrade, ItemAccessData}
     */
    private function find(int $id): array
    {
        $regrade = Regrade::query()->findOrFail($id);

        return [$regrade, $this->visits->open($regrade->quiz_id, Ability::RegradeQuizzes)];
    }

    /**
     * @param  list<Regrade>  $regrades
     * @return array<int, string>
     */
    private function names(array $regrades): array
    {
        $ids = array_values(array_unique(array_filter(array_merge(...array_map(fn (Regrade $regrade): array => [$regrade->requested_by, $regrade->confirmed_by], $regrades)))));

        return array_map(fn (UserSummaryData $user): string => $user->name, $this->users->findMany($ids));
    }
}
