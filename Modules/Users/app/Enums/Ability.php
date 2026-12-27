<?php

declare(strict_types=1);

namespace Modules\Users\Enums;

/**
 * Everything a role can allow. A module that needs a new ability adds it here and to the roles that get it.
 */
enum Ability: string
{
    case ManageSettings = 'site.settings.manage';
    case ManageSiteRoles = 'site.roles.manage';
    case ManageOrgUnits = 'org_units.manage';
    case AssignStaffRoles = 'staff_roles.assign';
    case CheckAccess = 'access.check';

    case ViewUsers = 'users.view';
    case ManageUsers = 'users.manage';
    case ResetPasswords = 'users.reset_password';
    case ArchiveUsers = 'users.archive';
    case EraseUsers = 'users.erase';

    case ManageSis = 'sis.manage';
    /** The address and key of the student system. */
    case ConfigureSis = 'sis.configure';
    case ViewReports = 'reports.view';

    case CreateCourses = 'course.create';
    case ViewCourses = 'course.view';
    case ViewHiddenCourses = 'course.view_hidden';
    case EditCourseSettings = 'course.edit_settings';
    case EditCourseContent = 'course.edit_content';
    case ArchiveCourses = 'course.archive';
    case ManageCoursePermissions = 'course.manage_permissions';
    case ViewMembers = 'members.view';
    case ViewMemberIdentity = 'members.view_identity';
    case ManageMembers = 'members.manage';

    case PostAnnouncements = 'announcements.post';
    /** Announcements for a whole unit or the university, outside courses. */
    case BroadcastAnnouncements = 'announcements.broadcast';
    case ParticipateInDiscussions = 'discussions.participate';
    case ModerateDiscussions = 'discussions.moderate';

    case ViewSubmissions = 'assignment.view_submissions';
    case GradeAssignments = 'assignment.grade';
    case ReleaseGrades = 'assignment.release_grades';
    case SubmitAssignments = 'assignment.submit';

    case PreviewQuizzes = 'quiz.preview';
    case AttemptQuizzes = 'quiz.attempt';
    case ViewQuizReports = 'quiz.view_reports';
    case GradeQuizzes = 'quiz.grade_manual';
    /** Correct the marks of everybody after a mistake in a question. */
    case RegradeQuizzes = 'quiz.regrade';
    case ManageQuestionBank = 'question_bank.manage';

    case ViewGradebook = 'gradebook.view_all';
    case EditGradebook = 'gradebook.edit';
    case ExportGradebook = 'gradebook.export';
    case ViewOwnGrades = 'gradebook.view_own';

    /**
     * Taking part in a course comes only from a course role, never from a staff role.
     */
    public function isParticipation(): bool
    {
        return in_array($this, [
            self::ParticipateInDiscussions,
            self::SubmitAssignments,
            self::AttemptQuizzes,
            self::ViewOwnGrades,
        ], true);
    }
}
