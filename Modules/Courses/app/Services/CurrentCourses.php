<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Carbon\CarbonImmutable;
use Modules\Courses\Contracts\OwnCourses;
use Modules\Courses\Data\CourseCardData;
use Modules\Courses\Data\OwnCourseData;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\AcademicTerm;
use Modules\Courses\Models\Course;
use Modules\Users\Contracts\OrgUnitDirectory;
use Modules\Users\Enums\Ability;

final readonly class CurrentCourses implements OwnCourses
{
    public function __construct(
        private CourseCards $cards,
        private OrgUnitDirectory $orgUnits,
        private CampusDates $dates,
    ) {}

    public function of(int $userId): array
    {
        $courses = array_values(Course::query()->ofMember($userId)->whereNull('courses.archived_at')->with('term')->get()->all());
        $units = $this->orgUnits->findMany(array_map(fn (Course $course): int => $course->org_unit_id, $courses));
        $own = [];

        foreach ($this->cards->of($courses) as $index => $card) {
            $course = $courses[$index];

            // A course in a hidden unit is hidden too.
            if ($card->role instanceof CourseRole && ($card->role->allows(Ability::ViewHiddenCourses) || ($units[$course->org_unit_id]->isVisible ?? false))) {
                $own[] = $this->describe($card, $card->role, $course->term);
            }
        }

        return $own;
    }

    private function describe(CourseCardData $card, CourseRole $role, ?AcademicTerm $term): OwnCourseData
    {
        $today = CarbonImmutable::parse($this->dates->today());
        $hasEnded = $term instanceof AcademicTerm && $term->ends_on->toDateString() < $today->toDateString();
        $days = $term instanceof AcademicTerm ? (int) CarbonImmutable::parse($term->starts_on->toDateString())->diffInDays($today) : -1;

        return new OwnCourseData(
            id: $card->id,
            code: $card->code,
            title: $card->title,
            url: $card->url,
            teachers: $card->teachers,
            role: $role,
            isVisible: $card->isVisible,
            term: $card->term,
            termWeek: $hasEnded || $days < 0 ? null : intdiv($days, 7) + 1,
            hasEnded: $hasEnded,
        );
    }
}
