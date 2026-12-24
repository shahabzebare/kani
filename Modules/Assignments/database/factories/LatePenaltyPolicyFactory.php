<?php

declare(strict_types=1);

namespace Modules\Assignments\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Assignments\Models\LatePenaltyPolicy;

/**
 * Rules for the whole university, unless a place is given.
 *
 * @extends Factory<LatePenaltyPolicy>
 */
final class LatePenaltyPolicyFactory extends Factory
{
    protected $model = LatePenaltyPolicy::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [];
    }
}
