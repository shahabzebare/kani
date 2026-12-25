<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Modules\Courses\Models\CourseGroup;

/**
 * Its people stay in the course with all their work.
 */
final readonly class DeleteGroup
{
    public function handle(CourseGroup $group): void
    {
        $group->delete();
    }
}
