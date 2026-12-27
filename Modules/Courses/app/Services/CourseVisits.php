<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Models\Course;
use Modules\Users\Contracts\OrgUnitDirectory;
use Modules\Users\Contracts\StaffAccess;
use Modules\Users\Enums\Ability;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Decides who gets into a course. One query, plus cached staff roles and units.
 */
final readonly class CourseVisits
{
    /** What archiving takes away. */
    private const array CHANGES = [
        Ability::EditCourseSettings, Ability::EditCourseContent, Ability::ManageMembers,
        Ability::PostAnnouncements, Ability::ParticipateInDiscussions, Ability::ModerateDiscussions,
        Ability::GradeAssignments, Ability::ReleaseGrades, Ability::SubmitAssignments,
        Ability::AttemptQuizzes, Ability::GradeQuizzes, Ability::RegradeQuizzes, Ability::ManageQuestionBank, Ability::EditGradebook,
    ];

    public function __construct(
        private StaffAccess $staff,
        private OrgUnitDirectory $orgUnits,
    ) {}

    public function find(int $courseId, int $userId): ?CourseVisit
    {
        $course = Course::query()->notDeleted()->withMembershipOf($userId)->find($courseId);

        if (! $course instanceof Course) {
            return null;
        }

        $access = new CourseAccessData(
            courseId: $course->id,
            orgUnitId: $course->org_unit_id,
            code: $course->code,
            title: $course->title,
            role: $course->member_role,
            isVisible: $this->isShown($course),
            isArchived: $course->archived_at !== null,
            abilities: $this->abilities($course, $userId),
        );

        if (! $access->can(Ability::ViewCourses)) {
            return null;
        }

        return $access->can(Ability::ViewHiddenCourses) || $access->isVisible
            ? new CourseVisit($course, $access, $userId)
            : null;
    }

    /**
     * Answers 404 when the person may not know about the course.
     */
    public function open(int $courseId, int $userId): CourseVisit
    {
        return $this->find($courseId, $userId) ?? throw new NotFoundHttpException;
    }

    /**
     * Also asks for an ability, and answers 403 without it.
     */
    public function openFor(Ability $ability, int $courseId, int $userId): CourseVisit
    {
        $visit = $this->open($courseId, $userId);
        $visit->access->authorize($ability);

        return $visit;
    }

    /**
     * @return list<Ability>
     */
    private function abilities(Course $course, int $userId): array
    {
        return array_values(array_filter(Ability::cases(), fn (Ability $ability): bool => ($course->archived_at === null || ! in_array($ability, self::CHANGES, true))
            && ($course->member_role?->allows($ability) === true || $this->staff->allows($userId, $ability, $course->org_unit_id))));
    }

    private function isShown(Course $course): bool
    {
        $unit = $this->orgUnits->findMany([$course->org_unit_id])[$course->org_unit_id] ?? null;

        return $course->is_visible && $unit?->isVisible === true;
    }
}
