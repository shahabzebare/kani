<?php

declare(strict_types=1);

namespace Modules\Quizzes\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Courses\Enums\CourseRole;
use Modules\Grades\Contracts\ActivityColumns;
use Modules\Quizzes\Actions\SaveQuiz;
use Modules\Quizzes\Data\QuizFormData;
use Modules\Quizzes\Exam\AttemptBuilder;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\Quiz;
use Modules\Quizzes\Services\CampusClock;
use Modules\Quizzes\Services\OwnAttempts;
use Modules\Quizzes\Services\QuizFacts;
use Modules\Quizzes\Services\QuizVisits;
use Modules\Quizzes\Services\StudentTimes;
use Modules\Quizzes\Services\UsedQuestions;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

final readonly class QuizController
{
    public function __construct(
        private CurrentUser $user,
        private QuizVisits $visits,
        private CourseHeader $header,
        private ActivityColumns $columns,
        private CampusClock $clock,
    ) {}

    public function show(int $quiz, QuizFacts $facts, OwnAttempts $attempts, AttemptBuilder $builder, StudentTimes $times, UsedQuestions $used): Response
    {
        $access = $this->visits->open($quiz);
        $found = Quiz::query()->with(['sections', 'slots'])->findOrFail($quiz);
        $isStaff = $access->course->can(Ability::PreviewQuizzes);
        $own = $access->course->role === CourseRole::Student ? $times->of($found, $this->user->id()) : $found;

        return Inertia::render('Quizzes::Quiz', [
            'course' => $this->header->of($access->course),
            'item' => $access->item,
            'facts' => $facts->of($own, isExtended: $own !== $found),
            'attempts' => $access->course->can(Ability::AttemptQuizzes) ? $attempts->of($found, $this->user->id()) : null,
            'staff' => $isStaff ? [
                'problem' => $this->problem($builder, $found),
                'states' => (object) Attempt::query()->ofQuiz($quiz)->toBase()->groupBy('state')->selectRaw('state, count(*) AS attempts')->pluck('attempts', 'state')->all(),
                'canEdit' => $access->course->can(Ability::EditCourseContent),
                'canGrade' => $access->course->can(Ability::GradeQuizzes),
                'canSeeResults' => $access->course->can(Ability::ViewQuizReports),
                'canRegrade' => $access->course->can(Ability::RegradeQuizzes),
                'isOutdated' => $access->course->can(Ability::RegradeQuizzes) && $used->hasOutdated($quiz),
            ] : null,
        ]);
    }

    public function create(int $section): Response
    {
        $course = $this->visits->addTo($section);

        return Inertia::render('Quizzes::QuizForm', [
            'course' => $this->header->of($course),
            'item' => null,
            'quiz' => null,
            'gradeCategories' => $this->columns->categories($course->courseId),
            'action' => route('quizzes.store', $section, false),
        ]);
    }

    public function store(int $section, QuizFormData $form, SaveQuiz $saveQuiz): RedirectResponse
    {
        $course = $this->visits->addTo($section);
        $id = $saveQuiz->handle($form, $this->user->id(), $course->courseId, $section);
        Inertia::flash('toast', __('quizzes.saved'));

        return to_route('quizzes.questions', $id);
    }

    public function edit(int $quiz): Response
    {
        $access = $this->visits->open($quiz, Ability::EditCourseContent);
        $found = Quiz::query()->with('sections')->findOrFail($quiz);
        $column = $this->columns->findMany([$quiz])[$quiz] ?? null;

        return Inertia::render('Quizzes::QuizForm', [
            'course' => $this->header->of($access->course),
            'item' => $access->item,
            'quiz' => [
                'preset' => $found->preset,
                'opensAt' => $this->clock->write($found->opens_at),
                'closesAt' => $this->clock->write($found->closes_at),
                'timeLimit' => $found->time_limit_seconds === null ? null : intdiv($found->time_limit_seconds, 60),
                'attempts' => $found->attempts_allowed,
                'gradeMethod' => $found->grade_method,
                'maxPoints' => (string) (float) ($column->maxPoints ?? '100'),
                'passPoints' => $column?->passPoints === null ? null : (string) (float) $column->passPoints,
                'categoryId' => $column?->categoryId,
                'perPage' => $found->questions_per_page,
                'navigation' => $found->navigation,
                'shuffleQuestions' => $found->sections->contains('shuffle_questions', true),
                'shuffleChoices' => $found->shuffle_choices,
                'password' => $found->password,
                'networks' => $found->allowed_networks,
                'review' => $found->review_preset,
                'anonymous' => $found->anonymous_grading,
            ],
            'gradeCategories' => $this->columns->categories($access->course->courseId),
            'action' => route('quizzes.update', $quiz, false),
        ]);
    }

    public function update(int $quiz, QuizFormData $form, SaveQuiz $saveQuiz): RedirectResponse
    {
        $access = $this->visits->open($quiz, Ability::EditCourseContent);
        $saveQuiz->handle($form, $this->user->id(), $access->course->courseId, $access->item->sectionId, $quiz);
        Inertia::flash('toast', __('quizzes.saved'));

        return to_route('quizzes.show', $quiz);
    }

    /**
     * Why nobody could start now, in the words the teacher needs to repair it.
     */
    private function problem(AttemptBuilder $builder, Quiz $quiz): ?string
    {
        try {
            $builder->build($quiz);
        } catch (ValidationException $validationException) {
            return $validationException->getMessage();
        }

        return null;
    }
}
