<?php

declare(strict_types=1);

namespace Modules\Courses\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Courses\Models\CourseGroup;

/**
 * @extends Factory<CourseGroup>
 */
final class CourseGroupFactory extends Factory
{
    protected $model = CourseGroup::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['name' => fake()->unique()->numerify('Group ####')];
    }
}
