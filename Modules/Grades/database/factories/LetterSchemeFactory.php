<?php

declare(strict_types=1);

namespace Modules\Grades\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Grades\Models\LetterScheme;

/**
 * @extends Factory<LetterScheme>
 */
final class LetterSchemeFactory extends Factory
{
    protected $model = LetterScheme::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['name' => ['en' => fake()->unique()->words(2, true)]];
    }
}
