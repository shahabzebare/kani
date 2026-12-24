<?php

declare(strict_types=1);

namespace Modules\Communication\Services;

use Modules\Communication\Enums\AnnouncementScope;

/**
 * Where an announcement is written.
 */
final readonly class AnnouncementPlace
{
    private function __construct(
        public AnnouncementScope $scope,
        public ?int $courseId,
        public ?int $orgUnitId,
        public bool $allowsUrgent,
    ) {}

    public static function course(int $courseId, bool $allowsUrgent): self
    {
        return new self(AnnouncementScope::Course, $courseId, null, $allowsUrgent);
    }

    public static function orgUnit(int $orgUnitId): self
    {
        return new self(AnnouncementScope::OrgUnit, null, $orgUnitId, true);
    }

    public static function site(): self
    {
        return new self(AnnouncementScope::Site, null, null, true);
    }
}
