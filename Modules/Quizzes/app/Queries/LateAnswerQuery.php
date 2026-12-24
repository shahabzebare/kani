<?php

declare(strict_types=1);

namespace Modules\Quizzes\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Quizzes\Enums\LateDecision;
use Modules\Quizzes\Models\LateAnswer;

/**
 * @extends Builder<LateAnswer>
 */
final class LateAnswerQuery extends Builder
{
    public function pending(): self
    {
        return $this->where('decision', LateDecision::Pending);
    }
}
