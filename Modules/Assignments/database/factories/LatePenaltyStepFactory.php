<?php

declare(strict_types=1);

namespace Modules\Assignments\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Assignments\Models\LatePenaltyStep;

/**
 * The last step, for everything later than the others.
 *
 * @extends Factory<LatePenaltyStep>
 */
final class LatePenaltyStepFactory extends Factory
{
    protected $model = LatePenaltyStep::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['position' => 11, 'penalty_percent' => 50];
    }
}
