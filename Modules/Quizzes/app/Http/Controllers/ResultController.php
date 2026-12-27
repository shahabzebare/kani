<?php

declare(strict_types=1);

namespace Modules\Quizzes\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Contracts\CourseGroups;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Courses\Contracts\CourseMembers;
use Modules\Courses\Data\PageLinksData;
use Modules\Courses\Enums\CourseRole;
use Modules\Grades\Contracts\ActivityColumns;
use Modules\Quizzes\Actions\DecideLateAnswer;
use Modules\Quizzes\Actions\SaveManualMark;
use Modules\Quizzes\Actions\SubmitAttempt;
use Modules\Quizzes\Data\AttemptRowData;
use Modules\Quizzes\Data\LateAnswerData;
use Modules\Quizzes\Data\MarkFormData;
use Modules\Quizzes\Data\ResultRowData;
use Modules\Quizzes\Data\ReviewOptionsData;
use Modules\Quizzes\Enums\SubmittedBy;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\AttemptEvent;
use Modules\Quizzes\Models\AttemptQuestion;
use Modules\Quizzes\Models\LateAnswer;
use Modules\Quizzes\Models\Quiz;
use Modules\Quizzes\Services\AttemptReview;
use Modules\Quizzes\Services\OwnAttempts;
use Modules\Quizzes\Services\QuizSummary;
use Modules\Quizzes\Services\QuizVisits;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Data\UserSummaryData;
use Modules\Users\Enums\Ability;

/**
 * The attempts of students, for staff.
 */
final readonly class ResultController
{
    private const int PER_PAGE = 50;

    public function __construct(
        private CurrentUser $user,
        private QuizVisits $visits,
        private CourseHeader $header,
        private ActivityColumns $columns,
        private OwnAttempts $rows,
    ) {}

    /**
     * Every student of the course in name order, also those who didn't take the quiz.
     */
    public function index(int $quiz, Request $request, CourseMembers $members, CourseGroups $groups, UserDirectory $users, QuizSummary $summary): Response
    {
        $access = $this->visits->open($quiz, Ability::ViewQuizReports);
        $found = Quiz::query()->findOrFail($quiz);
        $maxPoints = $this->columns->findMany([$quiz])[$quiz]->maxPoints ?? null;
        $search = $request->string('search')->limit(100, '')->value();
        $page = max(1, $request->integer('page', 1));
        $choice = $groups->choose($access->course, $this->user->id(), $request->filled('group') ? $request->integer('group') : null);
        $canSeeNumbers = $access->course->can(Ability::ViewMemberIdentity);
        $people = $users->page($choice->among($members->activeIds($found->course_id, CourseRole::Student)), $search, $page, self::PER_PAGE, namesOnly: ! $canSeeNumbers);
        $ids = array_map(fn (UserSummaryData $user): int => $user->id, $people->people);
        $attempts = Attempt::query()->ofQuiz($quiz)->whereIn('user_id', $ids)->orderBy('number')->get()->groupBy('user_id');

        return Inertia::render('Quizzes::Results', [
            'course' => $this->header->of($access->course),
            'item' => $access->item,
            'summary' => $summary->of($found, $maxPoints, $choice->userIds),
            'maxPoints' => $maxPoints === null ? null : (float) $maxPoints,
            'students' => array_map(fn (UserSummaryData $user): ResultRowData => new ResultRowData(
                userId: $user->id,
                name: $user->name,
                studentNumber: $canSeeNumbers ? $user->studentNumber : null,
                attempts: array_values(($attempts[$user->id] ?? collect())->map(fn (Attempt $attempt): AttemptRowData => $this->rows->row($found, $attempt, $maxPoints, $attempt->submitted_at !== null))->all()),
            ), $people->people),
            'pages' => new PageLinksData($page, self::PER_PAGE, $people->total),
            'search' => $search,
            'groups' => $choice->picker,
        ]);
    }

    public function show(int $attempt, AttemptReview $review, UserDirectory $users): Response
    {
        [$found, $access] = $this->visits->attempt($attempt, Ability::ViewQuizReports);
        $maxPoints = $this->columns->findMany([$found->quiz_id])[$found->quiz_id]->maxPoints ?? null;
        $isFinished = $found->submitted_at !== null;

        return Inertia::render('Quizzes::Review', [
            'course' => $this->header->of($access->course),
            'item' => $access->item,
            'student' => $users->findMany([$found->user_id])[$found->user_id]->name ?? '',
            'attempt' => $this->rows->row($found->quiz, $found, $maxPoints, true),
            'maxPoints' => $maxPoints === null ? null : (float) $maxPoints,
            'questions' => $isFinished ? $review->of($found->quiz_id, AttemptQuestion::query()->ofAttempt($attempt)->inOrder(), ReviewOptionsData::everything(), isGrader: true) : [],
            'late' => LateAnswer::query()->where('attempt_id', $attempt)->orderBy('position')->get()->map(fn (LateAnswer $late): LateAnswerData => new LateAnswerData(
                $late->id, $late->position, $late->received_at, $late->response, $late->decision,
            )),
            'events' => AttemptEvent::query()->where('attempt_id', $attempt)->orderBy('id')->limit(100)->get()->map(fn (AttemptEvent $event): array => [
                'kind' => $event->kind, 'at' => $event->occurred_at, 'ip' => $event->ip,
            ]),
            'canGrade' => $access->course->can(Ability::GradeQuizzes),
        ]);
    }

    public function mark(int $attempt, int $position, MarkFormData $form, SaveManualMark $saveManualMark): RedirectResponse
    {
        $this->visits->attempt($attempt, Ability::GradeQuizzes);
        $saveManualMark->handle($attempt, $position, $form, $this->user->id());
        Inertia::flash('toast', __('quizzes.saved'));

        return back();
    }

    public function decide(int $late, Request $request, DecideLateAnswer $decideLateAnswer): RedirectResponse
    {
        $this->visits->attempt(LateAnswer::query()->findOrFail($late)->attempt_id, Ability::GradeQuizzes);
        $decideLateAnswer->handle($late, $request->boolean('accept'), $this->user->id());
        Inertia::flash('toast', __('quizzes.saved'));

        return back();
    }

    /**
     * Hands in a running attempt for a student, such as one who left the hall.
     */
    public function submit(int $attempt, Request $request, SubmitAttempt $submitAttempt): RedirectResponse
    {
        $this->visits->attempt($attempt, Ability::GradeQuizzes);
        $submitAttempt->handle($attempt, SubmittedBy::Teacher, actorId: $this->user->id(), request: $request);
        Inertia::flash('toast', __('quizzes.saved'));

        return back();
    }
}
