<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Modules\Courses\Contracts\CourseGroups;
use Modules\Courses\Data\CourseGroupData;
use Modules\Courses\Data\GroupCandidateData;
use Modules\Courses\Data\GroupRowData;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\CourseMember;
use Modules\Courses\Queries\CourseMemberQuery;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Data\UserSummaryData;

/**
 * What teachers see about the groups of a course.
 */
final readonly class GroupList
{
    public function __construct(
        private CourseGroups $groups,
        private UserDirectory $users,
    ) {}

    /**
     * Any number of groups costs the same few queries.
     *
     * @return list<GroupRowData>
     */
    public function rows(int $courseId): array
    {
        $students = [];
        $staff = [];

        foreach ($this->people($courseId)->withRole(CourseRole::Student)->selectRaw('group_id, count(*) as people')->groupBy('group_id')->get() as $row) {
            $students[$row->group_id] = $row->people ?? 0;
        }

        foreach ($this->people($courseId)->where('role', '<>', CourseRole::Student)->orderBy('id')->get(['group_id', 'user_id']) as $row) {
            $staff[$row->group_id][] = $row->user_id;
        }

        $people = $this->users->findMany(array_values(array_unique(array_merge(...array_values($staff)))));

        return array_map(fn (CourseGroupData $group): GroupRowData => new GroupRowData(
            id: $group->id,
            name: $group->name,
            students: $students[$group->id] ?? 0,
            staff: array_map(fn (int $userId): string => $people[$userId]->name, $staff[$group->id] ?? []),
        ), $this->groups->of($courseId));
    }

    public function studentsWithoutGroup(int $courseId): int
    {
        return CourseMember::query()->inCourse($courseId)->active()->withRole(CourseRole::Student)->withoutGroup()->count();
    }

    /**
     * Everyone in the course who isn't in this group, in name order.
     *
     * @return list<GroupCandidateData>
     */
    public function candidates(int $courseId, int $groupId): array
    {
        $members = [];

        foreach (CourseMember::query()->inCourse($courseId)->enrolled()->notInGroup($groupId)->get(['id', 'user_id', 'role']) as $member) {
            $members[$member->user_id] = $member;
        }

        $ids = array_keys($members);
        $others = $this->groups->idsByUser($courseId, $ids);

        return array_map(fn (UserSummaryData $person): GroupCandidateData => new GroupCandidateData(
            id: $members[$person->id]->id,
            name: $person->name,
            initials: $person->initials,
            role: $members[$person->id]->role,
            username: $person->username,
            studentNumber: $person->studentNumber,
            hasGroup: isset($others[$person->id]),
        ), $this->users->page($ids, perPage: max(1, count($ids)))->people);
    }

    /**
     * Those who take part now, once for each group that they are in.
     */
    private function people(int $courseId): CourseMemberQuery
    {
        return CourseMember::query()->inCourse($courseId)->active()->joinGroups($courseId);
    }
}
