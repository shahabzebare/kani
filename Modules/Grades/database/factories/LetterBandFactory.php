<?php

declare(strict_types=1);

namespace Modules\Grades\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Grades\Models\LetterBand;

/**
 * @extends Factory<LetterBand>
 */
final class LetterBandFactory extends Factory
{
    protected $model = LetterBand::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['min_percent' => 50, 'code' => 'P', 'label' => ['en' => 'Pass'], 'is_pass' => true];
    }
}
