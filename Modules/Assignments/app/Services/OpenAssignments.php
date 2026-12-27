<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Modules\Assignments\Models\Assignment;
use Modules\Courses\Contracts\CourseAccess;
use Modules\Courses\Contracts\CourseMembers;
use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Data\ItemAccessData;
use Modules\Courses\Enums\CourseRole;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Finds what an address points to, for the signed-in person. Answers 404 for what they may not know about, and 403 for
 * what they may see and not do.
 */
final readonly class OpenAssignments
{
    public function __construct(
        private CurrentUser $user,
        private CourseAccess $access,
        private CourseMembers $members,
        private StudentDates $dates,
    ) {}

    public function open(int $itemId): OpenAssignment
    {
        $found = $this->access->item($itemId, $this->user->id());

        throw_unless($found instanceof ItemAccessData && $found->item->type === 'assignment', NotFoundHttpException::class);

        $open = new OpenAssignment(Assignment::query()->findOrFail($itemId), $found->item, $found->course);

        return $found->course->role === CourseRole::Student ? $this->asStudent($open, $this->user->id()) : $open;
    }

    /**
     * The same assignment with the dates of one student.
     */
    public function asStudent(OpenAssignment $open, int $studentId): OpenAssignment
    {
        $own = $this->dates->of($open->assignment, $studentId);

        return new OpenAssignment($own, $open->item, $open->course, $own !== $open->assignment);
    }

    public function openFor(Ability $ability, int $itemId): OpenAssignment
    {
        $open = $this->open($itemId);
        $open->course->authorize($ability);

        return $open;
    }

    /**
     * The course of a section that this person may add an assignment to.
     */
    public function courseOfSection(int $sectionId): CourseAccessData
    {
        $course = $this->access->section($sectionId, $this->user->id()) ?? throw new NotFoundHttpException;
        $course->authorize(Ability::EditCourseContent);

        return $course;
    }

    /**
     * The people whose work can be graded now.
     *
     * @param  list<int>  $userIds
     * @return list<int> those who are students of the course
     */
    public function studentsAmong(OpenAssignment $open, array $userIds): array
    {
        return array_values(array_intersect($userIds, $this->members->activeIds($open->course->courseId, CourseRole::Student)));
    }

    public function assertStudent(OpenAssignment $open, int $userId): void
    {
        throw_if($this->studentsAmong($open, [$userId]) === [], NotFoundHttpException::class);
    }
}
