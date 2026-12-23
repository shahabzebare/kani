<?php

declare(strict_types=1);

namespace Modules\Courses\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Courses\Models\ContentItem;
use Modules\Courses\Models\CourseSection;

/**
 * An item without details. Use the action of its type to get those too.
 *
 * @extends Factory<ContentItem>
 */
final class ContentItemFactory extends Factory
{
    protected $model = ContentItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['type' => 'page', 'title' => fake()->sentence(3)];
    }

    public function in(CourseSection $section): self
    {
        return $this->state(fn (): array => [
            'course_id' => $section->course_id,
            'section_id' => $section->id,
            'position' => ContentItem::query()->nextPosition($section->id),
        ]);
    }
}
