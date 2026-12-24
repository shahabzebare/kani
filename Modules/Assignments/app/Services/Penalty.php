<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

/**
 * What a late submission loses.
 */
final readonly class Penalty
{
    public function __construct(
        public int $lateBySeconds,
        public float $percent,
        public float $points,
        public ?int $policyId = null,
    ) {}

    /**
     * The columns of a grade that got this many points.
     *
     * @return array<string, float|int|null>
     */
    public function on(?float $points): array
    {
        return [
            'points' => $points,
            'late_by_seconds' => $this->lateBySeconds,
            'penalty_percent' => $this->percent,
            'penalty_points' => $this->points,
            'final_points' => $points === null ? null : round(max(0.0, $points - $this->points), 3),
            'penalty_policy_id' => $this->policyId,
        ];
    }
}
