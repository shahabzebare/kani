<?php

declare(strict_types=1);

namespace Modules\Courses\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\CourseSection;

/**
 * @extends Factory<CourseSection>
 */
final class CourseSectionFactory extends Factory
{
    protected $model = CourseSection::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [];
    }

    public function in(Course $course): self
    {
        return $this->state(fn (): array => [
            'course_id' => $course->id,
            'position' => CourseSection::query()->nextPosition($course->id),
        ]);
    }
}
