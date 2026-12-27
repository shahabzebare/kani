<?php

declare(strict_types=1);

namespace Modules\Courses\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Courses\Models\CourseGroupMember;

/**
 * @extends Factory<CourseGroupMember>
 */
final class CourseGroupMemberFactory extends Factory
{
    protected $model = CourseGroupMember::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [];
    }
}
