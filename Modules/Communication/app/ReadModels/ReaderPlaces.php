<?php

declare(strict_types=1);

namespace Modules\Communication\ReadModels;

use Illuminate\Support\Facades\DB;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberStatus;
use Modules\Users\Contracts\OrgUnitDirectory;
use Modules\Users\Data\OrgUnitSummaryData;
use Modules\Users\Data\Reach;

/**
 * Finds where a person studies, teaches and works. AnnouncementRecipients asks the same question the other way round,
 * so change the two together.
 */
final readonly class ReaderPlaces
{
    public function __construct(
        private OrgUnitDirectory $orgUnits,
        private OwnGroups $ownGroups,
    ) {}

    public function of(int $userId): Readership
    {
        $units = $this->units();
        $codes = [];
        $studentCourses = [];
        $staffCourses = [];
        $studentUnits = [];
        $staffUnits = [];

        $courses = DB::table('course_members as m')
            ->join('courses as c', 'c.id', '=', 'm.course_id')
            ->where('m.user_id', $userId)
            ->where('m.status', MemberStatus::Active->value)
            ->whereRaw('coalesce(m.starts_at <= now(), true) and coalesce(m.ends_at > now(), true)')
            ->whereRaw('c.deleted_at is null and c.archived_at is null')
            ->get(['c.id', 'c.code', 'c.org_unit_id', 'c.is_visible', 'm.role']);

        foreach ($courses as $course) {
            /** @var object{id: int, code: string, org_unit_id: int, is_visible: bool, role: string} $course */
            if ($course->role !== CourseRole::Student->value) {
                $codes[$course->id] = $course->code;
                $staffCourses[] = $course->id;
                $staffUnits[] = $course->org_unit_id;
            } elseif ($course->is_visible && ($units[$course->org_unit_id]->isVisible ?? false)) {
                $codes[$course->id] = $course->code;
                $studentCourses[] = $course->id;
                $studentUnits[] = $course->org_unit_id;
            }
        }

        $roles = DB::table('staff_roles')->where('user_id', $userId)->pluck('org_unit_id')->all();

        return new Readership(
            courseCodes: $codes,
            studentCourseIds: $studentCourses,
            staffCourseIds: $staffCourses,
            studentUnitIds: $this->withAncestors($studentUnits, $units),
            staffUnitIds: $this->withAncestors([...$staffUnits, ...array_values(array_filter($roles, is_int(...)))], $units),
            isStaff: $staffCourses !== [] || $roles !== [],
            ownGroups: $this->ownGroups->of($userId),
        );
    }

    /**
     * @return array<int, OrgUnitSummaryData>
     */
    private function units(): array
    {
        return array_column($this->orgUnits->options(new Reach(everywhere: true)), null, 'id');
    }

    /**
     * @param  list<int>  $ids
     * @param  array<int, OrgUnitSummaryData>  $units
     * @return list<int>
     */
    private function withAncestors(array $ids, array $units): array
    {
        $found = [];

        foreach ($ids as $id) {
            for ($unit = $units[$id] ?? null; $unit !== null && ! isset($found[$unit->id]); $unit = $units[$unit->parentId ?? 0] ?? null) {
                $found[$unit->id] = $unit->id;
            }
        }

        return array_values($found);
    }
}
