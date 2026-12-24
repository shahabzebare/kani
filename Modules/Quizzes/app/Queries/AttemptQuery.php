<?php

declare(strict_types=1);

namespace Modules\Quizzes\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Quizzes\Enums\AttemptState;
use Modules\Quizzes\Models\Attempt;

/**
 * @extends Builder<Attempt>
 */
final class AttemptQuery extends Builder
{
    /**
     * Attempts of students. Previews of teachers never count.
     */
    public function ofQuiz(int $quizId): self
    {
        return $this->where('quiz_id', $quizId)->where('is_preview', false);
    }

    public function open(): self
    {
        return $this->where('state', AttemptState::InProgress);
    }

    public function finished(): self
    {
        return $this->whereIn('state', [AttemptState::Submitted, AttemptState::NeedsGrading, AttemptState::Graded]);
    }

    /**
     * Marked attempts whose mark is not in the gradebook yet.
     */
    public function toSend(): self
    {
        return $this->where('is_preview', false)->where('marks_sent', false)->whereIn('state', [AttemptState::NeedsGrading, AttemptState::Graded]);
    }

    /**
     * The attempt, if this is the page that may save it.
     */
    public function ofSession(int $attemptId, string $tokenHash): self
    {
        return $this->with('quiz')->whereKey($attemptId)->whereRaw("session_token_hash = decode(?, 'hex')", [$tokenHash]);
    }

    /**
     * @return list<int>
     */
    public function quizIds(): array
    {
        return array_values(array_map(fn (Attempt $attempt): int => $attempt->quiz_id, $this->distinct()->get(['quiz_id'])->all()));
    }

    /**
     * @return list<int>
     */
    public function ids(): array
    {
        return array_values(array_map(fn (Attempt $attempt): int => $attempt->id, $this->get(['id'])->all()));
    }
}
