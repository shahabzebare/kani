<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Modules\Courses\Contracts\CourseGroups;
use Modules\Courses\Data\CourseGroupData;
use Modules\Courses\Data\GroupChoice;
use Modules\Courses\Data\MemberFilterData;
use Modules\Courses\Data\MemberRowData;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberStatus;
use Modules\Courses\Models\CourseMember;
use Modules\Courses\Queries\CourseMemberQuery;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Data\UserSummaryData;
use Modules\Users\Enums\Ability;

final readonly class MemberList
{
    public const int PER_PAGE = 50;

    public function __construct(
        private CourseGroups $groups,
        private UserDirectory $users,
    ) {}

    /**
     * One page of a course's people, in name order.
     *
     * @return array{rows: list<MemberRowData>, total: int}
     */
    public function page(CourseVisit $visit, MemberFilterData $filter, GroupChoice $choice, bool $managesTeachers): array
    {
        $access = $visit->access;
        $identified = $access->can(Ability::ViewMemberIdentity);

        $members = CourseMember::query()->inCourse($access->courseId)
            ->when($filter->role instanceof CourseRole, fn (CourseMemberQuery $query): CourseMemberQuery => $query->where('role', $filter->role))
            ->when($identified, fn (CourseMemberQuery $query): CourseMemberQuery => $query->enrolled(), fn (CourseMemberQuery $query): CourseMemberQuery => $query->active())
            ->get();
        $byUser = [];

        foreach ($members as $member) {
            $byUser[$member->user_id] = $member;
        }

        $page = $this->users->page($choice->among(array_keys($byUser)), $filter->search ?? '', $filter->page, self::PER_PAGE, namesOnly: ! $identified);
        $groups = $access->can(Ability::ViewHiddenCourses) && $choice->picker->groups !== []
            ? $this->groupNames($access->courseId, $choice, array_map(fn (UserSummaryData $person): int => $person->id, $page->people))
            : [];
        $rows = [];

        foreach ($page->people as $person) {
            $member = $byUser[$person->id];
            $rows[] = new MemberRowData(
                id: $member->id,
                name: $person->name,
                initials: $person->initials,
                role: $member->role,
                isSuspended: $member->status === MemberStatus::Suspended,
                username: $identified ? $person->username : null,
                studentNumber: $identified ? $person->studentNumber : null,
                lastAccessedAt: $identified ? $member->last_accessed_at : null,
                groups: $groups[$person->id] ?? [],
                canManage: $access->can(Ability::ManageMembers) && ($managesTeachers || $member->role->isManagedByTeachers()),
            );
        }

        return ['rows' => $rows, 'total' => $page->total];
    }

    /**
     * @return array<string, int> people per role
     */
    public function counts(int $courseId, GroupChoice $choice): array
    {
        $counts = array_fill_keys(array_map(fn (CourseRole $role): string => $role->value, CourseRole::cases()), 0);

        $people = CourseMember::query()->inCourse($courseId)->active()
            ->when($choice->userIds !== null, fn (CourseMemberQuery $query): CourseMemberQuery => $query->whereIntegerInRaw('user_id', $choice->userIds ?? []));

        foreach ($people->selectRaw('role, count(*) as people')->groupBy('role')->get() as $row) {
            $counts[$row->role->value] = $row->people ?? 0;
        }

        return $counts;
    }

    /**
     * @param  list<int>  $userIds
     * @return array<int, list<string>> keyed by user id
     */
    private function groupNames(int $courseId, GroupChoice $choice, array $userIds): array
    {
        $names = array_column(array_map(fn (CourseGroupData $group): array => [$group->id, $group->name], $choice->picker->groups), 1, 0);

        // In the order of the picker, which is the order of the names.
        return array_map(
            fn (array $ids): array => array_values(array_intersect_key($names, array_flip($ids))),
            $this->groups->idsByUser($courseId, $userIds),
        );
    }
}
