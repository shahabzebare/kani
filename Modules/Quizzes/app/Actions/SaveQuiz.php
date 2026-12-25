<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Courses\Contracts\CourseContents;
use Modules\Grades\Contracts\ActivityColumns;
use Modules\Grades\Contracts\ActivityMarks;
use Modules\Grades\Data\ActivityColumnData;
use Modules\Quizzes\Data\QuizFormData;
use Modules\Quizzes\Events\QuizRescheduled;
use Modules\Quizzes\Jobs\RunSendMarks;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\Quiz;
use Modules\Quizzes\Models\QuizSection;
use Modules\Quizzes\Services\CampusClock;
use Modules\Quizzes\Services\ReviewPolicy;
use Modules\Quizzes\Services\StudentTimes;
use Modules\Quizzes\Services\TimeNotices;

/**
 * Adds a quiz, or changes the settings of one. Students who are in the middle of it get the new times too.
 */
final readonly class SaveQuiz
{
    public function __construct(
        private CourseContents $contents,
        private ActivityColumns $columns,
        private ActivityMarks $marks,
        private ReviewPolicy $policy,
        private RescheduleAttempts $reschedule,
        private CampusClock $clock,
        private StudentTimes $times,
        private TimeNotices $notices,
    ) {}

    /**
     * @return int the content item's id
     */
    public function handle(QuizFormData $form, int $userId, int $courseId, int $sectionId, ?int $itemId = null): int
    {
        return DB::transaction(function () use ($form, $userId, $courseId, $sectionId, $itemId): int {
            // Waits for students who are starting now, and holds back those who come next.
            $quiz = $itemId === null ? null : Quiz::query()->lockForUpdate()->findOrFail($itemId);
            $id = $itemId ?? $this->contents->add($sectionId, 'quiz', $form->details, $userId);

            if ($quiz instanceof Quiz) {
                $openedAt = $quiz->opens_at;
                $extended = $this->times->studentIds($quiz);
                $before = $this->times->ofMany(clone $quiz, $extended);
                $quiz->update([...$this->values($form), 'layout_version' => $quiz->layout_version + 1]);

                if ($quiz->wasChanged(['opens_at', 'closes_at', 'time_limit_seconds'])) {
                    event(new QuizRescheduled($courseId, $id, $userId, $quiz->opens_at, $quiz->closes_at, $openedAt, $extended));
                    // Those with an extension may keep the times they had.
                    $this->notices->send($before, $this->times->ofMany($quiz, $extended), $userId);
                }

                QuizSection::query()->where('quiz_id', $id)->update(['shuffle_questions' => $form->shuffleQuestions]);
                DB::update('UPDATE quiz_slots SET page = coalesce((position - 1) / nullif(?::integer, 0), 0) + 1 WHERE quiz_id = ?', [$form->perPage, $id]);
            } else {
                $quiz = Quiz::query()->create(['id' => $id, 'course_id' => $courseId, 'layout_version' => 1, ...$this->values($form)]);
                QuizSection::query()->create(['quiz_id' => $id, 'position' => 1, 'shuffle_questions' => $form->shuffleQuestions]);
            }

            $this->columns->save($id, $courseId, new ActivityColumnData($form->maxPoints, $form->passPoints, $form->categoryId), $userId);

            if ($itemId !== null) {
                // After the quiz itself, because this shows the new times on the course page.
                $this->contents->update($id, $form->details);
                $this->bringUpToDate($quiz, $userId);
            }

            return $id;
        });
    }

    /**
     * The new maximum, grade method and times can change every mark, and whether students see them.
     */
    private function bringUpToDate(Quiz $quiz, int $userId): void
    {
        $this->reschedule->handle($quiz);

        if (! Attempt::query()->ofQuiz($quiz->id)->finished()->exists()) {
            return;
        }

        if ($this->policy->showsMarks($quiz)) {
            $this->marks->release($quiz->id, null, 'quiz', $userId);
        } else {
            $quiz->update(['marks_released_at' => null]);
            $this->marks->unrelease($quiz->id, null, 'quiz', $userId);
        }

        Attempt::query()->ofQuiz($quiz->id)->finished()->toBase()->update(['marks_sent' => false]);
        dispatch(new RunSendMarks($quiz->id))->afterCommit();
    }

    /**
     * @return array<string, mixed>
     */
    private function values(QuizFormData $form): array
    {
        return [
            'preset' => $form->preset,
            'opens_at' => $this->clock->read($form->opensAt),
            'closes_at' => $this->clock->read($form->closesAt),
            'time_limit_seconds' => $form->timeLimit === null ? null : $form->timeLimit * 60,
            'attempts_allowed' => $form->attempts,
            'grade_method' => $form->gradeMethod,
            'questions_per_page' => $form->perPage,
            'navigation' => $form->navigation,
            'shuffle_choices' => $form->shuffleChoices,
            'password' => $form->password === null || mb_trim($form->password) === '' ? null : mb_trim($form->password),
            'allowed_networks' => $form->networks,
            'review_preset' => $form->review,
            'anonymous_grading' => $form->anonymous,
        ];
    }
}
