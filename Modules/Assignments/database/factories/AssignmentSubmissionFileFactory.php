<?php

declare(strict_types=1);

namespace Modules\Assignments\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Assignments\Models\AssignmentSubmissionFile;

/**
 * @extends Factory<AssignmentSubmissionFile>
 */
final class AssignmentSubmissionFileFactory extends Factory
{
    protected $model = AssignmentSubmissionFile::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['position' => 0];
    }
}
