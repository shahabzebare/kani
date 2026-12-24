<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Modules\Courses\Contracts\CourseAccess;
use Modules\Courses\Data\CourseAccessData;
use Modules\Grades\Models\GradeCategory;
use Modules\Grades\Models\GradeItem;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

/**
 * Opens the gradebook of a course for the signed-in person, or answers with 404 or 403.
 */
final readonly class GradebookVisits
{
    public function __construct(
        private CurrentUser $user,
        private CourseAccess $courses,
        private Gradebooks $gradebooks,
        private OutlineReader $outlines,
    ) {}

    public function course(int $courseId): CourseAccessData
    {
        return $this->courses->course($courseId, $this->user->id()) ?? abort(404);
    }

    public function courseFor(Ability $ability, int $courseId): CourseAccessData
    {
        $course = $this->course($courseId);
        $course->authorize($ability);

        return $course;
    }

    public function outline(int $courseId): GradebookOutline
    {
        return $this->outlines->read($this->gradebooks->open($courseId));
    }

    public function column(int $courseId, int $columnId): GradeItem
    {
        return GradeItem::query()->inCourse($courseId)->findOrFail($columnId);
    }

    public function category(int $courseId, int $categoryId): GradeCategory
    {
        return GradeCategory::query()->inCourse($courseId)->findOrFail($categoryId);
    }
}
