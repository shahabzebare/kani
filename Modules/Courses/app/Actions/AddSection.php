<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Modules\Courses\Models\CourseSection;
use Modules\Courses\Services\CourseStructure;

final readonly class AddSection
{
    public function __construct(private CourseStructure $structure) {}

    /**
     * Adds an empty section at the end of the course.
     */
    public function handle(int $courseId): int
    {
        return $this->structure->change($courseId, fn (): int => CourseSection::query()->create([
            'course_id' => $courseId,
            'position' => CourseSection::query()->nextPosition($courseId),
        ])->id);
    }
}
