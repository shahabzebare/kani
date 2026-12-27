<?php

declare(strict_types=1);

namespace Modules\Courses\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\CourseSection;
use Modules\Courses\Services\CourseSearchText;

/**
 * Set org_unit_id yourself: units belong to another module. Tests use Tests\Support\Campus.
 *
 * @extends Factory<Course>
 */
final class CourseFactory extends Factory
{
    protected $model = Course::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('CS-####??'),
            'title' => fake()->sentence(3),
            'search_text' => $this->searchText(...),
            'starts_at' => now()->subWeek(),
            'is_visible' => true,
        ];
    }

    public function configure(): self
    {
        return $this->afterCreating(function (Course $course): void {
            CourseSection::query()->create(['course_id' => $course->id, 'position' => 0]);
            $course->refresh();
        });
    }

    /**
     * @param  array{code: string, title: string, alt_title?: string|null}  $attributes
     */
    private function searchText(array $attributes): string
    {
        return resolve(CourseSearchText::class)->from($attributes['code'], $attributes['title'], $attributes['alt_title'] ?? null);
    }
}
