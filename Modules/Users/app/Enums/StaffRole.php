<?php

declare(strict_types=1);

namespace Modules\Users\Enums;

/**
 * The roles held outside courses. A site role covers the whole university, an organisation role covers one unit and
 * everything under it.
 */
enum StaffRole: string
{
    case SiteAdmin = 'site_admin';
    case Registrar = 'registrar';
    case OrgManager = 'org_manager';
    case OrgViewer = 'org_viewer';

    private const array OVERSIGHT = [
        Ability::ViewUsers,
        Ability::ViewReports,
        Ability::ViewCourses,
        Ability::ViewHiddenCourses,
        Ability::ViewMembers,
        Ability::ViewMemberIdentity,
        Ability::ViewSubmissions,
        Ability::ViewQuizReports,
        Ability::ViewGradebook,
        Ability::ExportGradebook,
    ];

    private const array COURSE_OFFICE = [
        Ability::ManageUsers,
        Ability::AssignStaffRoles,
        Ability::CreateCourses,
        Ability::EditCourseSettings,
        Ability::ArchiveCourses,
        Ability::ManageMembers,
        Ability::BroadcastAnnouncements,
    ];

    public function isSiteWide(): bool
    {
        return $this === self::SiteAdmin || $this === self::Registrar;
    }

    public function allows(Ability $ability): bool
    {
        return match ($this) {
            self::SiteAdmin => ! $ability->isParticipation(),
            self::Registrar => in_array($ability, [
                ...self::OVERSIGHT,
                ...self::COURSE_OFFICE,
                Ability::ResetPasswords,
                Ability::ArchiveUsers,
                Ability::CheckAccess,
                Ability::ManageSis,
            ], true),
            self::OrgManager => in_array($ability, [...self::OVERSIGHT, ...self::COURSE_OFFICE, Ability::PreviewQuizzes], true),
            self::OrgViewer => in_array($ability, self::OVERSIGHT, true),
        };
    }
}
