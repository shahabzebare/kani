<?php

declare(strict_types=1);

namespace Modules\Grades\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Grades\Models\GradeEntry;

/**
 * @extends Factory<GradeEntry>
 */
final class GradeEntryFactory extends Factory
{
    protected $model = GradeEntry::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [];
    }
}
