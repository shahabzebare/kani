<?php

declare(strict_types=1);

namespace Modules\Quizzes\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Quizzes\Enums\ReviewPreset;
use Modules\Quizzes\Models\Quiz;

/**
 * @extends Builder<Quiz>
 */
final class QuizQuery extends Builder
{
    /**
     * Closed quizzes whose marks waited for that and were not released yet.
     */
    public function toRelease(): self
    {
        return $this->whereNull('marks_released_at')
            ->whereIn('review_preset', [ReviewPreset::Exam, ReviewPreset::MarksAfterClose])
            ->where('closes_at', '<=', now());
    }
}
