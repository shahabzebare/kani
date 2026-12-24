<?php

declare(strict_types=1);

namespace Modules\Grades\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Grades\Models\Gradebook;

/**
 * @extends Factory<Gradebook>
 */
final class GradebookFactory extends Factory
{
    protected $model = Gradebook::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [];
    }
}
