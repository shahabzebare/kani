<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Modules\Quizzes\Data\ReviewOptionsData;
use Modules\Quizzes\Enums\AttemptState;
use Modules\Quizzes\Enums\ReviewPreset;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\Quiz;

/**
 * What a student may see of their own attempt now.
 */
final readonly class ReviewPolicy
{
    public function options(Quiz $quiz, Attempt $attempt): ReviewOptionsData
    {
        return $attempt->state === AttemptState::InProgress ? new ReviewOptionsData : $quiz->review_preset->options($quiz->isClosed());
    }

    /**
     * Whether marks that are ready now are shown now.
     */
    public function showsMarks(Quiz $quiz): bool
    {
        return $quiz->review_preset === ReviewPreset::Practice || ($quiz->review_preset->waitsForClose() && $quiz->isClosed());
    }
}
