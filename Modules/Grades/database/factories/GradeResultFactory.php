<?php

declare(strict_types=1);

namespace Modules\Grades\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Grades\Models\GradeResult;

/**
 * @extends Factory<GradeResult>
 */
final class GradeResultFactory extends Factory
{
    protected $model = GradeResult::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [];
    }
}
