<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Modules\Quizzes\Models\Regrade;
use Modules\Quizzes\Models\RegradeResult;

/**
 * Keeps the numbers of a regrade: first of the preview, in the end what really happened.
 */
final readonly class RegradeResults
{
    private const int ROWS_AT_ONCE = 1000;

    /**
     * Call it in the transaction that changes the status.
     */
    public function replace(Regrade $regrade, RegradePlan $plan): void
    {
        RegradeResult::query()->where('regrade_id', $regrade->id)->delete();

        foreach (array_chunk($plan->students, self::ROWS_AT_ONCE) as $students) {
            RegradeResult::query()->insert(array_map(fn (StudentChange $student): array => [
                'regrade_id' => $regrade->id,
                'user_id' => $student->userId,
                'old_points' => $student->old,
                'new_points' => $student->new,
                'was_seen' => $student->wasSeen,
                'is_kept' => $student->isKept,
            ], $students));
        }
    }
}
