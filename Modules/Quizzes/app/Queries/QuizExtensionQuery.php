<?php

declare(strict_types=1);

namespace Modules\Quizzes\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Quizzes\Models\QuizExtension;

/**
 * @extends Builder<QuizExtension>
 */
final class QuizExtensionQuery extends Builder
{
    public function ofQuiz(int $quizId): self
    {
        return $this->where('quiz_id', $quizId);
    }
}
