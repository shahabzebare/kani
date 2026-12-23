<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Modules\Courses\Models\Course;

final readonly class RestoreCourse
{
    public function handle(int $courseId): void
    {
        Course::query()->whereKey($courseId)->update(['deleted_at' => null, 'deleted_by' => null]);
    }
}
