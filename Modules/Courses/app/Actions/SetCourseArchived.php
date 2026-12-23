<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Modules\Courses\Models\Course;

final readonly class SetCourseArchived
{
    public function handle(int $courseId, bool $archived): void
    {
        Course::query()->whereKey($courseId)->update(['archived_at' => $archived ? now() : null]);
    }
}
