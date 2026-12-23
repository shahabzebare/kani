<?php

declare(strict_types=1);

namespace Modules\Courses\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberSource;
use Modules\Courses\Models\CourseMember;
use Modules\Courses\Models\CourseMemberSource;

/**
 * @extends Factory<CourseMember>
 */
final class CourseMemberFactory extends Factory
{
    protected $model = CourseMember::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['role' => CourseRole::Student];
    }

    public function configure(): self
    {
        return $this->afterCreating(function (CourseMember $member): void {
            CourseMemberSource::query()->insert(['course_member_id' => $member->id, 'source' => MemberSource::Manual]);
        });
    }
}
