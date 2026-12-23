<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Modules\Courses\Models\Course;
use Modules\Users\Contracts\KeepsOrgUnitsActive;

final readonly class CourseNeedsUnit implements KeepsOrgUnitsActive
{
    public function reasonToKeep(int $orgUnitId): ?string
    {
        $count = Course::query()->notDeleted()->whereNull('archived_at')->where('org_unit_id', $orgUnitId)->count();

        return match ($count) {
            0 => null,
            1 => __('courses.unit_has_course'),
            default => strtr(__('courses.unit_has_courses'), [':count' => (string) $count]),
        };
    }
}
