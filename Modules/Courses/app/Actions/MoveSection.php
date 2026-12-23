<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Modules\Courses\Models\CourseSection;
use Modules\Courses\Services\CourseStructure;

final readonly class MoveSection
{
    public function __construct(private CourseStructure $structure) {}

    /**
     * @param  int  $position  its new number. The general section always stays 0
     */
    public function handle(CourseSection $section, int $position): void
    {
        if ($section->isGeneral()) {
            return;
        }

        $this->structure->change($section->course_id, function () use ($section, $position): void {
            $others = array_values(array_diff(CourseSection::query()->ofCourse($section->course_id)->ids(), [$section->id]));
            array_splice($others, max(1, $position), 0, [$section->id]);

            CourseSection::query()->placeInOrder($others);
        });
    }
}
