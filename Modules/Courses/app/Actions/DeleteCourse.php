<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Modules\Courses\Models\Course;

/**
 * Puts a course in the site's recycle bin. Nothing inside it is touched, so restoring brings everything back.
 */
final readonly class DeleteCourse
{
    public function handle(int $courseId, int $userId): void
    {
        Course::query()->whereKey($courseId)->update(['deleted_at' => now(), 'deleted_by' => $userId]);
    }
}
