<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Carbon\CarbonImmutable;
use Modules\Quizzes\Data\ReviewOptionsData;
use Modules\Quizzes\Enums\AttemptState;
use Modules\Quizzes\Enums\ReviewPreset;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\Quiz;
use Modules\Quizzes\ReadModels\ExtendedTimes;

/**
 * What a student may see of their own attempt now.
 */
final readonly class ReviewPolicy
{
    public function __construct(private ExtendedTimes $times) {}

    public function options(Quiz $quiz, Attempt $attempt): ReviewOptionsData
    {
        if ($attempt->state === AttemptState::InProgress) {
            return new ReviewOptionsData;
        }

        $options = $quiz->review_preset->options($quiz->isClosed());

        return $options->attempt && $this->answersFrom($quiz)?->isFuture() === true ? new ReviewOptionsData(marks: $options->marks) : $options;
    }

    /**
     * When students can see right and wrong answers after an exam. That is once the last student has finished, because
     * somebody with an extension could still be answering the same questions. Null when nothing has to wait.
     */
    public function answersFrom(Quiz $quiz): ?CarbonImmutable
    {
        return $quiz->review_preset === ReviewPreset::Exam ? $this->times->lastClose($quiz->id) : null;
    }

    /**
     * Whether marks that are ready now are shown now. The closing time of the class decides, also for a student with an
     * extension: marks tell nothing about the answers.
     */
    public function showsMarks(Quiz $quiz): bool
    {
        return $quiz->review_preset === ReviewPreset::Practice || ($quiz->review_preset->waitsForClose() && $quiz->isClosed());
    }
}
