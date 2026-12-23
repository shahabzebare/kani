<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Modules\Courses\Models\CourseSection;
use Modules\Courses\Services\CourseStructure;

final readonly class SetSectionVisible
{
    public function __construct(private CourseStructure $structure) {}

    public function handle(CourseSection $section, bool $visible): void
    {
        $this->structure->change($section->course_id, fn (): bool => $section->update(['is_visible' => $visible || $section->isGeneral()]));
    }
}
