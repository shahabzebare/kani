<?php

declare(strict_types=1);

namespace Modules\Assignments\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Assignments\Models\Assignment;

/**
 * An assignment for files, with a due date in a week. Coursework in Tests\Support also makes its content item and column.
 *
 * @extends Factory<Assignment>
 */
final class AssignmentFactory extends Factory
{
    protected $model = Assignment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['due_at' => now()->addWeek()];
    }
}
