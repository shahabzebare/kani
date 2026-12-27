<?php

declare(strict_types=1);

namespace Modules\Quizzes\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Quizzes\Enums\RegradeStatus;
use Modules\Quizzes\Models\Regrade;

/**
 * @extends Builder<Regrade>
 */
final class RegradeQuery extends Builder
{
    /**
     * The one that is not finished. A quiz has at most one.
     */
    public function openOf(int $quizId): self
    {
        return $this->where('quiz_id', $quizId)->whereIn('status', [RegradeStatus::Checking, RegradeStatus::Ready, RegradeStatus::Applying]);
    }

    public function inStatus(RegradeStatus ...$statuses): self
    {
        return $this->whereIn('status', $statuses);
    }
}
