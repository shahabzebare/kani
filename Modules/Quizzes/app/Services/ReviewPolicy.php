<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Carbon\CarbonImmutable;
use Modules\Quizzes\Data\ReviewOptionsData;
use Modules\Quizzes\Enums\AttemptState;
use Modules\Quizzes\Enums\ReviewPhase;
use Modules\Quizzes\Enums\ReviewPreset;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\Quiz;

/**
 * What a student may see of their own attempt now.
 */
final readonly class ReviewPolicy
{
    private const int IMMEDIATELY_SECONDS = 120;

    public function options(Quiz $quiz, Attempt $attempt): ReviewOptionsData
    {
        return $quiz->review_preset->options($this->phase($quiz, $attempt));
    }

    /**
     * Whether marks that are ready now are shown now.
     */
    public function showsMarks(Quiz $quiz): bool
    {
        return $quiz->review_preset === ReviewPreset::Practice || ($quiz->review_preset->waitsForClose() && $quiz->isClosed());
    }

    private function phase(Quiz $quiz, Attempt $attempt): ReviewPhase
    {
        return match (true) {
            $attempt->state === AttemptState::InProgress => ReviewPhase::During,
            $quiz->isClosed() => ReviewPhase::AfterClose,
            $attempt->submitted_at instanceof CarbonImmutable && $attempt->submitted_at->addSeconds(self::IMMEDIATELY_SECONDS)->isFuture() => ReviewPhase::ImmediatelyAfter,
            default => ReviewPhase::LaterWhileOpen,
        };
    }
}
