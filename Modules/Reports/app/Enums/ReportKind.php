<?php

declare(strict_types=1);

namespace Modules\Reports\Enums;

use Modules\Users\Enums\Ability;

enum ReportKind: string
{
    case Missing = 'missing';
    case Grades = 'grades';
    case Inactive = 'inactive';

    /**
     * A report shows nothing that its reader couldn't already open elsewhere, so it asks for the same abilities as the
     * pages it draws from. Whoever has only some of them doesn't get the report.
     *
     * @return non-empty-list<Ability>
     */
    public function needs(): array
    {
        return match ($this) {
            self::Missing => [Ability::ViewMembers, Ability::ViewSubmissions, Ability::ViewQuizReports],
            self::Grades => [Ability::ViewMembers, Ability::ViewGradebook],
            // The participants page shows the last visit only with this ability.
            self::Inactive => [Ability::ViewMembers, Ability::ViewMemberIdentity],
        };
    }

    /**
     * To take the report away as a file, besides what it needs.
     */
    public function exportNeeds(): Ability
    {
        return $this === self::Grades ? Ability::ExportGradebook : Ability::ViewMemberIdentity;
    }
}
