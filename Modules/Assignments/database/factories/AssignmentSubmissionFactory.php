<?php

declare(strict_types=1);

namespace Modules\Assignments\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Assignments\Enums\SubmissionStatus;
use Modules\Assignments\Models\AssignmentSubmission;

/**
 * Work that was handed in now.
 *
 * @extends Factory<AssignmentSubmission>
 */
final class AssignmentSubmissionFactory extends Factory
{
    protected $model = AssignmentSubmission::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['status' => SubmissionStatus::Submitted, 'submitted_at' => now(), 'first_saved_at' => now()];
    }
}
