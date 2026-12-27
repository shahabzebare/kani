<?php

declare(strict_types=1);

namespace Modules\Quizzes\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Quizzes\Models\QuizSlot;

/**
 * @extends Builder<QuizSlot>
 */
final class QuizSlotQuery extends Builder
{
    /**
     * @return list<int>
     */
    public function ids(): array
    {
        return array_values(array_map(fn (QuizSlot $slot): int => $slot->id, $this->get(['id'])->all()));
    }
}
