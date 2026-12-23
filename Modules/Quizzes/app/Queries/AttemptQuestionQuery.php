<?php

declare(strict_types=1);

namespace Modules\Quizzes\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Quizzes\Models\AttemptQuestion;

/**
 * @extends Builder<AttemptQuestion>
 */
final class AttemptQuestionQuery extends Builder
{
    public function ofAttempt(int $attemptId): self
    {
        return $this->where('attempt_id', $attemptId);
    }

    public function at(int $attemptId, int $position): self
    {
        return $this->ofAttempt($attemptId)->where('position', $position);
    }

    /**
     * @return list<AttemptQuestion> in the order the student sees them
     */
    public function inOrder(): array
    {
        return array_values($this->orderBy('position')->get()->all());
    }
}
