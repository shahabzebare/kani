<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Modules\Courses\Data\MemberFilterData;
use Modules\Courses\Data\MemberRowData;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberStatus;
use Modules\Courses\Models\CourseMember;
use Modules\Courses\Queries\CourseMemberQuery;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Enums\Ability;

final readonly class MemberList
{
    public const int PER_PAGE = 50;

    public function __construct(private UserDirectory $users) {}

    /**
     * One page of a course's people, in name order.
     *
     * @return array{rows: list<MemberRowData>, total: int}
     */
    public function page(CourseVisit $visit, MemberFilterData $filter, bool $managesTeachers): array
    {
        $access = $visit->access;
        $identified = $access->can(Ability::ViewMemberIdentity);

        $members = CourseMember::query()->inCourse($access->courseId)
            ->when($filter->role instanceof CourseRole, fn (CourseMemberQuery $query): CourseMemberQuery => $query->where('role', $filter->role))
            ->when($identified, fn (CourseMemberQuery $query): CourseMemberQuery => $query->enrolled(), fn (CourseMemberQuery $query): CourseMemberQuery => $query->active())
            ->get()
            ->keyBy('user_id');

        $page = $this->users->page(array_values(array_map(fn (CourseMember $member): int => $member->user_id, $members->all())), $filter->search ?? '', $filter->page, self::PER_PAGE);
        $rows = [];

        foreach ($page->people as $person) {
            $member = $members->get($person->id);

            if (! $member instanceof CourseMember) {
                continue;
            }

            $rows[] = new MemberRowData(
                id: $member->id,
                name: $person->name,
                initials: $person->initials,
                role: $member->role,
                isSuspended: $member->status === MemberStatus::Suspended,
                username: $identified ? $person->username : null,
                studentNumber: $identified ? $person->studentNumber : null,
                lastAccessedAt: $identified ? $member->last_accessed_at : null,
                canManage: $access->can(Ability::ManageMembers) && ($managesTeachers || $member->role->isManagedByTeachers()),
            );
        }

        return ['rows' => $rows, 'total' => $page->total];
    }

    /**
     * @return array<string, int> people per role
     */
    public function counts(int $courseId): array
    {
        $counts = array_fill_keys(array_map(fn (CourseRole $role): string => $role->value, CourseRole::cases()), 0);

        foreach (CourseMember::query()->inCourse($courseId)->active()->selectRaw('role, count(*) as people')->groupBy('role')->get() as $row) {
            $counts[$row->role->value] = $row->people ?? 0;
        }

        return $counts;
    }
}
