<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Collator;
use Modules\Courses\Contracts\CourseGroups;
use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Data\CourseGroupData;
use Modules\Courses\Data\GroupChoice;
use Modules\Courses\Data\GroupPickerData;
use Modules\Courses\Models\CourseGroup;
use Modules\Courses\Models\CourseGroupMember;
use Modules\Courses\Models\CourseMember;
use Modules\Users\Enums\Ability;

final readonly class EloquentCourseGroups implements CourseGroups
{
    public function of(int $courseId): array
    {
        $groups = CourseGroup::query()->inCourse($courseId)->get(['id', 'name'])->all();

        return $this->inNameOrder(array_map(fn (CourseGroup $group): CourseGroupData => new CourseGroupData($group->id, $group->name), $groups));
    }

    public function choose(CourseAccessData $course, int $userId, ?int $groupId): GroupChoice
    {
        $seesAll = $course->can(Ability::ViewHiddenCourses);
        $groups = $this->inNameOrder(array_map(
            fn (CourseGroup $group): CourseGroupData => new CourseGroupData($group->id, $group->name, $group->is_own === true),
            CourseGroup::query()->inCourse($course->courseId)->withOwn($userId)->get()->all(),
        ));
        $own = array_values(array_filter($groups, fn (CourseGroupData $group): bool => $group->isOwn));
        $others = array_values(array_filter($groups, fn (CourseGroupData $group): bool => ! $group->isOwn));

        $offered = $seesAll ? [...$own, ...$others] : $own;
        $offersNoGroup = $seesAll && $offered !== [];
        $isOffered = $groupId === GroupChoice::NO_GROUP ? $offersNoGroup : array_any($offered, fn (CourseGroupData $group): bool => $group->id === $groupId);

        return new GroupChoice(
            new GroupPickerData($offered, $isOffered ? $groupId : null, $offersNoGroup),
            $groupId !== null && $isOffered ? $this->memberIds($course->courseId, $groupId) : null,
        );
    }

    public function idsByUser(int $courseId, array $userIds): array
    {
        $found = [];
        $rows = CourseMember::query()->inCourse($courseId)->enrolled()->whereIntegerInRaw('user_id', $userIds)
            ->joinSub(CourseGroupMember::query()->inCourse($courseId)->select('group_id', 'course_member_id'), 'g', 'g.course_member_id', '=', 'course_members.id')
            ->orderBy('group_id')
            ->get(['user_id', 'group_id']);

        foreach ($rows as $row) {
            $found[$row->user_id][] = $row->group_id ?? 0;
        }

        return $found;
    }

    public function memberIds(int $courseId, int $groupId): array
    {
        $members = CourseMember::query()->inCourse($courseId)->enrolled();

        return ($groupId === GroupChoice::NO_GROUP ? $members->withoutGroup() : $members->inGroup($groupId))->orderBy('user_id')->userIds();
    }

    /**
     * @param  array<CourseGroupData>  $groups
     * @return list<CourseGroupData>
     */
    private function inNameOrder(array $groups): array
    {
        $collator = new Collator(app()->getLocale());
        $collator->setAttribute(Collator::NUMERIC_COLLATION, Collator::ON);
        usort($groups, fn (CourseGroupData $a, CourseGroupData $b): int => (int) $collator->compare($a->name, $b->name));

        return $groups;
    }
}
