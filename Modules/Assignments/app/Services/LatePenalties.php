<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Modules\Assignments\Models\LatePenaltyPolicy;
use Modules\Assignments\Models\LatePenaltyStep;

/**
 * Works out late penalties. A penalty is a part of the assignment's maximum, not of the mark the student got.
 */
final readonly class LatePenalties
{
    /**
     * The penalty of work that is this late, whatever mark it gets.
     */
    public function for(int $lateBySeconds, float $maxPoints, ?LatePenaltyPolicy $policy): Penalty
    {
        if ($lateBySeconds <= 0 || ! $policy instanceof LatePenaltyPolicy) {
            return new Penalty(max(0, $lateBySeconds), 0.0, 0.0);
        }

        $percent = $this->percent($lateBySeconds, $policy);

        return new Penalty($lateBySeconds, $percent, round($maxPoints * $percent / 100, 2), $policy->id);
    }

    private function percent(int $lateBySeconds, LatePenaltyPolicy $policy): float
    {
        $step = $policy->steps->first(fn (LatePenaltyStep $step): bool => $step->late_up_to === null || $lateBySeconds <= $step->late_up_to * 60);

        return $step->penalty_percent ?? 0.0;
    }
}
