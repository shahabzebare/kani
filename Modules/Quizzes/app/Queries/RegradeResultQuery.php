<?php

declare(strict_types=1);

namespace Modules\Quizzes\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Quizzes\Models\RegradeResult;

/**
 * @extends Builder<RegradeResult>
 */
final class RegradeResultQuery extends Builder
{
    /**
     * Those who lose most come first, because the teacher should look at them.
     */
    public function worstFirst(): self
    {
        return $this->orderByRaw('coalesce(new_points, 0) - coalesce(old_points, 0), user_id');
    }
}
