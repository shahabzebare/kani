<?php

declare(strict_types=1);

namespace Modules\Courses\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Courses\Enums\MemberSource;
use Modules\Courses\Models\CourseMemberSource;

/**
 * @extends Factory<CourseMemberSource>
 */
final class CourseMemberSourceFactory extends Factory
{
    protected $model = CourseMemberSource::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['source' => MemberSource::Sis, 'source_ref' => fake()->unique()->numerify('SIS-#####')];
    }
}
