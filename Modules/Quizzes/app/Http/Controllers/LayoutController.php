<?php

declare(strict_types=1);

namespace Modules\Quizzes\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Questions\Contracts\QuestionBank;
use Modules\Quizzes\Actions\ArrangeQuiz;
use Modules\Quizzes\Data\LayoutFormData;
use Modules\Quizzes\Data\SlotRowData;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\Quiz;
use Modules\Quizzes\Models\QuizSlot;
use Modules\Quizzes\Services\QuizVisits;
use Modules\Users\Enums\Ability;

final readonly class LayoutController
{
    public function __construct(private QuizVisits $visits) {}

    public function edit(int $quiz, CourseHeader $header, QuestionBank $bank): Response
    {
        $access = $this->visits->open($quiz, Ability::EditCourseContent);
        $found = Quiz::query()->with('slots')->findOrFail($quiz);
        $questions = $bank->questions($found->course_id, array_values(array_filter($found->slots->pluck('question_id')->all(), is_int(...))));
        $categories = $bank->categories($found->course_id);
        $names = array_column($categories, 'name', 'id');

        return Inertia::render('Quizzes::Layout', [
            'course' => $header->of($access->course),
            'item' => $access->item,
            'slots' => $found->slots->map(fn (QuizSlot $slot): SlotRowData => new SlotRowData(
                id: $slot->id,
                questionId: $slot->question_id,
                categoryId: $slot->random_category_id,
                withSubcategories: $slot->random_include_subcategories,
                name: $slot->question_id === null ? $names[(int) $slot->random_category_id] ?? '' : $questions[$slot->question_id]->name,
                kind: $slot->question_id === null ? null : $questions[$slot->question_id]->kind,
                isReady: $slot->question_id === null || $questions[$slot->question_id]->versionId !== null,
                maxMark: $slot->max_mark,
            )),
            'version' => $found->layout_version,
            'perPage' => $found->questions_per_page,
            'isLocked' => Attempt::query()->ofQuiz($quiz)->exists(),
            'categories' => $categories,
        ]);
    }

    public function update(int $quiz, LayoutFormData $form, ArrangeQuiz $arrangeQuiz): RedirectResponse
    {
        $this->visits->open($quiz, Ability::EditCourseContent);
        $arrangeQuiz->handle($quiz, $form);
        Inertia::flash('toast', __('quizzes.saved'));

        return to_route('quizzes.questions', $quiz);
    }
}
