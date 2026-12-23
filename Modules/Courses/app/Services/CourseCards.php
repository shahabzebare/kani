<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Modules\Courses\Data\CourseCardData;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\AcademicTerm;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\CourseMember;
use Modules\Users\Contracts\OrgUnitDirectory;
use Modules\Users\Contracts\UserDirectory;

/**
 * Describes a page of courses with a fixed number of queries.
 */
final readonly class CourseCards
{
    public function __construct(
        private UserDirectory $users,
        private OrgUnitDirectory $orgUnits,
        private DescribeTerm $describeTerm,
    ) {}

    /**
     * @param  list<Course>  $courses  with their terms loaded
     * @return list<CourseCardData>
     */
    public function of(array $courses): array
    {
        $teachers = $this->teachers(array_map(fn (Course $course): int => $course->id, $courses));
        $units = $this->orgUnits->findMany(array_map(fn (Course $course): int => $course->org_unit_id, $courses));

        return array_map(fn (Course $course): CourseCardData => new CourseCardData(
            id: $course->id,
            code: $course->code,
            title: $course->title,
            url: route('courses.show', $course->id, false),
            teachers: $teachers[$course->id] ?? [],
            term: $course->term instanceof AcademicTerm ? $this->describeTerm->name($course->term) : null,
            orgUnit: $units[$course->org_unit_id]->name ?? '',
            isVisible: $course->is_visible,
            isArchived: $course->archived_at !== null,
            role: $course->member_role,
        ), $courses);
    }

    /**
     * @param  list<int>  $courseIds
     * @return array<int, list<string>> names keyed by course id
     */
    private function teachers(array $courseIds): array
    {
        $members = CourseMember::query()->whereIn('course_id', $courseIds)->active()->withRole(CourseRole::Teacher)->orderBy('id')->get(['course_id', 'user_id']);
        $people = $this->users->findMany(array_values(array_unique(array_map(fn (CourseMember $member): int => $member->user_id, $members->all()))));
        $names = [];

        foreach ($members as $member) {
            if (isset($people[$member->user_id])) {
                $names[$member->course_id][] = $people[$member->user_id]->name;
            }
        }

        return $names;
    }
}
