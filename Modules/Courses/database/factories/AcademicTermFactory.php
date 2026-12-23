<?php

declare(strict_types=1);

namespace Modules\Courses\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Courses\Models\AcademicTerm;

/**
 * @extends Factory<AcademicTerm>
 */
final class AcademicTermFactory extends Factory
{
    protected $model = AcademicTerm::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ['en' => 'Autumn 2026'],
            'starts_on' => '2026-10-04',
            'ends_on' => '2027-01-21',
        ];
    }
}
