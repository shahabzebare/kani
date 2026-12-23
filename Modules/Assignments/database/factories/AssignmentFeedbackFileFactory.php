<?php

declare(strict_types=1);

namespace Modules\Assignments\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Assignments\Models\AssignmentFeedbackFile;

/**
 * @extends Factory<AssignmentFeedbackFile>
 */
final class AssignmentFeedbackFileFactory extends Factory
{
    protected $model = AssignmentFeedbackFile::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['position' => 0];
    }
}
