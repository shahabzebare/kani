<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Courses\Contracts\CourseContents;
use Modules\Questions\Contracts\QuestionBank;
use Modules\Questions\Data\BankCategoryData;
use Modules\Quizzes\Data\LayoutFormData;
use Modules\Quizzes\Exam\ExamStore;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\Quiz;
use Modules\Quizzes\Models\QuizSection;
use Modules\Quizzes\Models\QuizSlot;

/**
 * Sets the questions of a quiz. Not possible once a student has started, so that everyone gets the same exam.
 */
final readonly class ArrangeQuiz
{
    public function __construct(
        private QuestionBank $bank,
        private ExamStore $store,
        private CourseContents $contents,
    ) {}

    /**
     * @throws ValidationException when students have started, or someone else changed the questions meanwhile
     */
    public function handle(int $quizId, LayoutFormData $form): void
    {
        DB::transaction(function () use ($quizId, $form): void {
            // Waits for students who are starting now, and holds back those who come next.
            $quiz = Quiz::query()->lockForUpdate()->findOrFail($quizId);

            $this->check($quiz, $form);
            $this->deletePreviews($quizId);

            $section = QuizSection::query()->where('quiz_id', $quizId)->firstOrFail();
            $known = QuizSlot::query()->where('quiz_id', $quizId)->pluck('id')->all();
            $kept = [];
            $sum = 0.0;

            foreach ($form->slots as $index => $slot) {
                $values = [
                    'quiz_id' => $quizId,
                    'section_id' => $section->id,
                    'question_id' => $slot->questionId,
                    'random_category_id' => $slot->questionId === null ? $slot->categoryId : null,
                    'random_include_subcategories' => $slot->questionId === null && $slot->withSubcategories,
                    'position' => $index + 1,
                    'page' => $quiz->questions_per_page === 0 ? 1 : intdiv($index, $quiz->questions_per_page) + 1,
                    'max_mark' => $slot->maxMark,
                ];
                $sum += (float) $slot->maxMark;

                if ($slot->id !== null && in_array($slot->id, $known, true) && ! in_array($slot->id, $kept, true)) {
                    QuizSlot::query()->whereKey($slot->id)->update($values);
                    $kept[] = $slot->id;
                } else {
                    $kept[] = QuizSlot::query()->create($values)->id;
                }
            }

            QuizSlot::query()->where('quiz_id', $quizId)->whereKeyNot($kept)->delete();
            $quiz->update(['sum_marks' => $sum, 'layout_version' => $quiz->layout_version + 1]);
        });

        $this->contents->refresh($quizId);
    }

    private function check(Quiz $quiz, LayoutFormData $form): void
    {
        $questionIds = [];
        $categoryIds = [];
        foreach ($form->slots as $slot) {
            if ($slot->questionId !== null) {
                $questionIds[] = $slot->questionId;
            } elseif ($slot->categoryId !== null) {
                $categoryIds[] = $slot->categoryId;
            }
        }

        $problem = match (true) {
            Attempt::query()->ofQuiz($quiz->id)->exists() => 'locked',
            $quiz->layout_version !== $form->version => 'changed',
            count($questionIds) + count($categoryIds) < count($form->slots) => 'gone',
            count($this->bank->questions($quiz->course_id, $questionIds)) < count($questionIds) => 'gone',
            $categoryIds !== [] && array_diff($categoryIds, $this->categoryIds($quiz->course_id)) !== [] => 'gone',
            default => null,
        };

        if ($problem !== null) {
            throw ValidationException::withMessages(['slots' => __("quizzes.layout.{$problem}")]);
        }
    }

    /**
     * @return list<int>
     */
    private function categoryIds(int $courseId): array
    {
        return array_map(fn (BankCategoryData $category): int => $category->id, $this->bank->categories($courseId));
    }

    private function deletePreviews(int $quizId): void
    {
        $previews = Attempt::query()->where('quiz_id', $quizId)->where('is_preview', true)->ids();

        Attempt::query()->whereKey($previews)->delete();
        DB::afterCommit(fn () => $this->store->forget($previews));
    }
}
