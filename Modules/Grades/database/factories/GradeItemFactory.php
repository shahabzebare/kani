<?php

declare(strict_types=1);

namespace Modules\Grades\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Grades\Enums\ReleaseState;
use Modules\Grades\Models\GradeItem;

/**
 * @extends Factory<GradeItem>
 */
final class GradeItemFactory extends Factory
{
    protected $model = GradeItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['name' => ['en' => fake()->words(2, true)], 'max_points' => 10, 'release_state' => ReleaseState::Released];
    }
}
