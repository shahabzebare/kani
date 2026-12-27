<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Modules\Core\Contracts\ProvidesSearchResults;
use Modules\Core\Data\SearchGroupData;
use Modules\Core\Data\SearchItemData;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\AcademicTerm;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\CourseMember;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Contracts\OrgUnitDirectory;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Data\UserSummaryData;
use Modules\Users\Enums\Ability;

/**
 * Finds the courses a person may open, and for teachers and assistants the people in their current courses.
 *
 * Students don't find people here. They have the list of participants in each course.
 */
final readonly class CourseSearch implements ProvidesSearchResults
{
    public function __construct(
        private CurrentUser $me,
        private OrgUnitDirectory $orgUnits,
        private UserDirectory $users,
        private DescribeTerm $describeTerm,
    ) {}

    public function find(string $text, int $limit): array
    {
        return [
            new SearchGroupData('courses', __('ui.search_courses'), $this->courses($text, $limit)),
            new SearchGroupData('people', __('ui.search_people'), $this->people($text, $limit)),
        ];
    }

    /**
     * @return list<SearchItemData>
     */
    private function courses(string $text, int $limit): array
    {
        $courses = Course::query()
            ->withMembershipOf($this->me->id())
            ->openTo($this->me->reach(Ability::ViewCourses), $this->me->reach(Ability::ViewHiddenCourses), $this->orgUnits->hidden())
            ->matching($text)
            ->bestFirst($text)
            ->with('term')
            ->limit($limit)
            ->get();
        $units = $this->orgUnits->findMany(array_values($courses->map(fn (Course $course): int => $course->org_unit_id)->all()));

        return array_values($courses->map(fn (Course $course): SearchItemData => new SearchItemData(
            key: "course-{$course->id}",
            label: $course->title,
            icon: 'courses',
            href: route('courses.show', $course->id, false),
            detail: implode(' · ', array_filter([
                $course->term instanceof AcademicTerm ? $this->describeTerm->name($course->term) : null,
                $units[$course->org_unit_id]->name ?? null,
                $course->archived_at === null ? null : __('ui.archived'),
            ], is_string(...))),
            hint: $course->code,
        ))->all());
    }

    /**
     * Each person once, with the link to the participants of the course that was opened last.
     *
     * @return list<SearchItemData>
     */
    private function people(string $text, int $limit): array
    {
        // The course that was opened last comes first.
        $titles = Course::query()
            ->ofMember($this->me->id())
            ->whereNull('courses.archived_at')
            ->whereIn('member.role', array_filter(CourseRole::cases(), fn (CourseRole $role): bool => $role->allows(Ability::ViewMemberIdentity)))
            ->get()
            ->mapWithKeys(fn (Course $course): array => [$course->id => $course->title])
            ->all();
        $sharedCourses = [];

        foreach (CourseMember::query()->enrolled()->whereIn('course_id', array_keys($titles))->get(['course_id', 'user_id']) as $member) {
            $sharedCourses[$member->user_id][] = $member->course_id;
        }

        return array_map(function (UserSummaryData $person) use ($titles, $sharedCourses): SearchItemData {
            $course = array_values(array_intersect(array_keys($titles), $sharedCourses[$person->id]))[0];

            return new SearchItemData(
                key: "person-{$person->id}",
                label: $person->name,
                icon: 'users',
                href: route('courses.members.index', ['course' => $course, 'search' => $person->username], false),
                detail: $titles[$course],
                hint: $person->studentNumber ?? $person->username,
            );
        }, $this->users->searchAmong(array_keys($sharedCourses), $text, $limit));
    }
}
