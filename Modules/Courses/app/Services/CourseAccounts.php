<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Modules\Courses\Models\Course;
use Modules\Courses\Models\CourseMember;
use Modules\Users\Contracts\ProvidesAccountGroups;
use Modules\Users\Data\AccountGroupData;

/**
 * Lets staff activate the new accounts of one course together.
 */
final readonly class CourseAccounts implements ProvidesAccountGroups
{
    public const string KEY = 'course';

    public function key(): string
    {
        return self::KEY;
    }

    public function find(int $id): ?AccountGroupData
    {
        $course = Course::query()->notDeleted()->find($id);

        return $course instanceof Course
            ? new AccountGroupData("{$course->code} · {$course->title}", CourseMember::query()->inCourse($id)->active()->userIds())
            : null;
    }
}
