<?php

declare(strict_types=1);

namespace Modules\Communication\ReadModels;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Communication\Enums\AnnouncementScope;
use Modules\Communication\Enums\Audience;
use Modules\Communication\Models\Announcement;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberStatus;
use Modules\Users\Contracts\OrgUnitDirectory;
use Modules\Users\Data\OrgUnitSummaryData;
use Modules\Users\Data\Reach;
use Modules\Users\Enums\AccountStatus;

/**
 * Who is notified of an announcement. ReaderPlaces asks the same question the other way round, so change the two
 * together.
 */
final readonly class AnnouncementRecipients
{
    public function __construct(private OrgUnitDirectory $orgUnits) {}

    /**
     * Everyone the announcement is for except its author, each person once.
     *
     * @return list<int> user ids
     */
    public function of(Announcement $announcement): array
    {
        $unitIds = $announcement->org_unit_id === null ? null : $this->orgUnits->withDescendants($announcement->org_unit_id);

        if ($announcement->scope === AnnouncementScope::Site && $announcement->audience === Audience::Everyone) {
            $people = DB::table('users as u')->select('u.id');
        } else {
            $people = $this->members($announcement, $unitIds);

            if ($announcement->scope !== AnnouncementScope::Course && $announcement->audience !== Audience::Students) {
                $people->union($this->staff($unitIds));
            }
        }

        $ids = DB::query()->fromSub($people, 'p')
            ->join('users as r', 'r.id', '=', 'p.id')
            ->where('r.status', AccountStatus::Active->value)
            ->where('r.id', '<>', $announcement->author_id)
            ->orderBy('r.id')
            ->pluck('r.id');

        return array_values(array_filter($ids->all(), is_int(...)));
    }

    /**
     * The code of the course, for the text of a notification. Null outside courses.
     */
    public function courseCode(Announcement $announcement): ?string
    {
        $code = $announcement->course_id === null ? null : DB::table('courses')->where('id', $announcement->course_id)->value('code');

        return is_string($code) ? $code : null;
    }

    /**
     * @param  list<int>|null  $unitIds
     */
    private function members(Announcement $announcement, ?array $unitIds): Builder
    {
        $student = CourseRole::Student->value;

        return DB::table('course_members as m')
            ->join('courses as c', 'c.id', '=', 'm.course_id')
            ->select('m.user_id as id')
            ->distinct()
            ->where('m.status', MemberStatus::Active->value)
            ->whereRaw('coalesce(m.starts_at <= now(), true) and coalesce(m.ends_at > now(), true)')
            ->whereRaw('c.deleted_at is null and c.archived_at is null')
            ->when($announcement->course_id !== null, fn (Builder $query): Builder => $query->where('c.id', $announcement->course_id))
            ->when($unitIds !== null, fn (Builder $query): Builder => $query->whereIntegerInRaw('c.org_unit_id', $unitIds ?? []))
            ->when($announcement->audience === Audience::Students, fn (Builder $query): Builder => $query->where('m.role', $student))
            ->when($announcement->audience === Audience::Staff, fn (Builder $query): Builder => $query->where('m.role', '<>', $student))
            // Nobody, when the group was deleted.
            ->when($announcement->audience === Audience::Group, fn (Builder $query): Builder => $query
                ->whereExists(DB::table('course_group_members as g')->whereColumn('g.course_member_id', 'm.id')->where('g.group_id', $announcement->group_id ?? 0)))
            // Students can't open a hidden course, so they hear nothing from it.
            ->where(fn (Builder $query): Builder => $query
                ->where('m.role', '<>', $student)
                ->orWhere(fn (Builder $query): Builder => $query
                    ->whereRaw('c.is_visible')
                    ->whereNotIn('c.org_unit_id', $this->hiddenUnitIds())));
    }

    /**
     * People with a staff role in these units, or anywhere.
     *
     * @param  list<int>|null  $unitIds
     */
    private function staff(?array $unitIds): Builder
    {
        return DB::table('staff_roles as s')
            ->select('s.user_id as id')
            ->when($unitIds !== null, fn (Builder $query): Builder => $query->whereIntegerInRaw('s.org_unit_id', $unitIds ?? []));
    }

    /**
     * @return list<int>
     */
    private function hiddenUnitIds(): array
    {
        $hidden = array_filter($this->orgUnits->options(new Reach(everywhere: true)), fn (OrgUnitSummaryData $unit): bool => ! $unit->isVisible);

        return array_values(array_map(fn (OrgUnitSummaryData $unit): int => $unit->id, $hidden));
    }
}
