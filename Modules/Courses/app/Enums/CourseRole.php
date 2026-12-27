<?php

declare(strict_types=1);

namespace Modules\Courses\Enums;

use Modules\Users\Enums\Ability;

/**
 * What a person is in one course.
 */
enum CourseRole: string
{
    case Teacher = 'teacher';
    case Assistant = 'assistant';
    case Student = 'student';
    case Viewer = 'viewer';

    public function allows(Ability $ability): bool
    {
        return in_array($ability, $this->abilities(), true);
    }

    /**
     * A teacher adds and changes everyone but other teachers. Those come from the registrar.
     */
    public function isManagedByTeachers(): bool
    {
        return $this !== self::Teacher;
    }

    /**
     * @return list<Ability>
     */
    private function abilities(): array
    {
        return match ($this) {
            self::Teacher => [
                Ability::ViewCourses, Ability::ViewHiddenCourses, Ability::EditCourseSettings, Ability::EditCourseContent,
                Ability::ViewMembers, Ability::ViewMemberIdentity, Ability::ManageMembers,
                Ability::PostAnnouncements, Ability::ParticipateInDiscussions, Ability::ModerateDiscussions,
                Ability::ViewSubmissions, Ability::GradeAssignments, Ability::ReleaseGrades,
                Ability::PreviewQuizzes, Ability::ViewQuizReports, Ability::GradeQuizzes, Ability::RegradeQuizzes, Ability::ManageQuestionBank,
                Ability::ViewGradebook, Ability::EditGradebook, Ability::ExportGradebook,
            ],
            self::Assistant => [
                Ability::ViewCourses, Ability::ViewHiddenCourses,
                Ability::ViewMembers, Ability::ViewMemberIdentity,
                Ability::PostAnnouncements, Ability::ParticipateInDiscussions, Ability::ModerateDiscussions,
                Ability::ViewSubmissions, Ability::GradeAssignments,
                Ability::PreviewQuizzes, Ability::ViewQuizReports, Ability::GradeQuizzes,
                Ability::ViewGradebook, Ability::ExportGradebook,
            ],
            self::Student => [
                Ability::ViewCourses, Ability::ViewMembers, Ability::ParticipateInDiscussions,
                Ability::SubmitAssignments, Ability::AttemptQuizzes, Ability::ViewOwnGrades,
            ],
            self::Viewer => [
                Ability::ViewCourses, Ability::ViewHiddenCourses, Ability::ViewMembers,
                Ability::ViewSubmissions, Ability::PreviewQuizzes, Ability::ViewQuizReports, Ability::ViewGradebook,
            ],
        };
    }
}
