<?php

declare(strict_types=1);

namespace Modules\Quizzes\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Contracts\CourseContents;
use Modules\Grades\Contracts\ActivityColumns;
use Modules\Quizzes\Actions\OpenAttempt;
use Modules\Quizzes\Actions\StartAttempt;
use Modules\Quizzes\Actions\SubmitAttempt;
use Modules\Quizzes\Data\ReviewOptionsData;
use Modules\Quizzes\Enums\AttemptState;
use Modules\Quizzes\Enums\SubmittedBy;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\AttemptQuestion;
use Modules\Quizzes\Services\AttemptReview;
use Modules\Quizzes\Services\AttemptRules;
use Modules\Quizzes\Services\OwnAttempts;
use Modules\Quizzes\Services\QuizVisits;
use Modules\Quizzes\Services\ReviewPolicy;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

/**
 * A person's own attempts.
 */
final readonly class AttemptController
{
    public function __construct(
        private CurrentUser $user,
        private QuizVisits $visits,
        private StartAttempt $startAttempt,
    ) {}

    public function store(int $quiz, Request $request): RedirectResponse
    {
        $this->visits->open($quiz, Ability::AttemptQuizzes);
        $id = $this->startAttempt->handle($quiz, $this->user->id(), $request, password: $request->string('password')->value());

        return to_route('attempts.show', $id);
    }

    public function preview(int $quiz, Request $request): RedirectResponse
    {
        $this->visits->open($quiz, Ability::PreviewQuizzes);

        return to_route('attempts.show', $this->startAttempt->handle($quiz, $this->user->id(), $request, isPreview: true));
    }

    /**
     * The running attempt, or how it ended.
     */
    public function show(int $attempt, Request $request, OpenAttempt $openAttempt, SubmitAttempt $submitAttempt, AttemptRules $rules, CourseContents $contents, AttemptReview $review, ReviewPolicy $policy, OwnAttempts $rows, ActivityColumns $columns): Response|RedirectResponse
    {
        $found = Attempt::query()->with('quiz')->where('user_id', $this->user->id())->findOrFail($attempt);

        if ($found->state === AttemptState::InProgress && $rules->isOver($found)) {
            $submitAttempt->handle($attempt, SubmittedBy::Deadline);
            $found->refresh();
        }

        // Not through the course: a student who is in the middle of an exam stays in it, whatever happens to the course.
        $title = $contents->findMany([$found->quiz_id])[$found->quiz_id]->title ?? '';

        if ($found->state === AttemptState::InProgress) {
            return $rules->isInside($request->ip(), $found->quiz->allowed_networks)
                ? Inertia::render('Quizzes::Attempt', ['title' => $title, 'quizId' => $found->quiz_id, 'attempt' => $openAttempt->handle($found, $request)])
                : to_route('quizzes.show', $found->quiz_id);
        }

        $options = $found->is_preview ? ReviewOptionsData::everything() : $policy->options($found->quiz, $found);
        $column = $columns->findMany([$found->quiz_id])[$found->quiz_id] ?? null;
        $isShown = $found->is_preview || ($options->marks && ! $rows->isHidden($found->quiz_id, $found->user_id, $column));

        if (! $isShown) {
            $options = $options->withoutMarks();
        }

        return Inertia::render('Quizzes::Receipt', [
            'title' => $title,
            'quizId' => $found->quiz_id,
            'isPreview' => $found->is_preview,
            'attempt' => $rows->row($found->quiz, $found, $isShown ? $column?->maxPoints : null, $options->attempt),
            'maxPoints' => $column === null ? null : (float) $column->maxPoints,
            'review' => $found->quiz->review_preset,
            'closesAt' => $found->quiz->closes_at,
            // Set while the student has to wait for others before seeing right and wrong answers.
            'answersFrom' => $options->attempt || $found->is_preview ? null : $policy->answersFrom($found->quiz),
            'answered' => AttemptQuestion::query()->ofAttempt($attempt)->where('answered', true)->count(),
            'questions' => $options->attempt ? $review->of($found->quiz_id, AttemptQuestion::query()->ofAttempt($attempt)->inOrder(), $options) : [],
            'total' => AttemptQuestion::query()->ofAttempt($attempt)->count(),
        ]);
    }
}
