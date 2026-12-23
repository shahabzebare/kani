<?php

declare(strict_types=1);

namespace Modules\Assignments\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Assignments\Models\AssignmentGrade;

/**
 * @extends Factory<AssignmentGrade>
 */
final class AssignmentGradeFactory extends Factory
{
    protected $model = AssignmentGrade::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['attempt' => 1, 'graded_at' => now()];
    }
}
