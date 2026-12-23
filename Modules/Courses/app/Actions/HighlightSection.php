<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Modules\Courses\Models\Course;
use Modules\Courses\Models\CourseSection;
use Modules\Courses\Services\CourseStructure;

/**
 * Marks the section the class is working on now. One at a time.
 */
final readonly class HighlightSection
{
    public function __construct(private CourseStructure $structure) {}

    public function handle(CourseSection $section, bool $highlighted): void
    {
        $this->structure->change($section->course_id, fn (): int => Course::query()->whereKey($section->course_id)
            ->update(['highlighted_section_id' => $highlighted ? $section->id : null]));
    }
}
