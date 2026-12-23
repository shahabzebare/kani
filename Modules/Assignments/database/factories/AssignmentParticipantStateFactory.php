<?php

declare(strict_types=1);

namespace Modules\Assignments\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Assignments\Models\AssignmentParticipantState;

/**
 * @extends Factory<AssignmentParticipantState>
 */
final class AssignmentParticipantStateFactory extends Factory
{
    protected $model = AssignmentParticipantState::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['locked_at' => now()];
    }
}
