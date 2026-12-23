<?php

declare(strict_types=1);

namespace Modules\Grades\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Grades\Models\GradeCategory;

/**
 * @extends Factory<GradeCategory>
 */
final class GradeCategoryFactory extends Factory
{
    protected $model = GradeCategory::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['name' => ['en' => fake()->words(2, true)]];
    }
}
