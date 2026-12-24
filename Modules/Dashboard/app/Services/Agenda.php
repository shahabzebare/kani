<?php

declare(strict_types=1);

namespace Modules\Dashboard\Services;

use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Tag;
use Modules\Courses\Contracts\ProvidesDeadlines;
use Modules\Courses\Data\DeadlineData;
use Modules\Courses\Data\OwnCourseData;
use Modules\Courses\Enums\CourseRole;
use Modules\Users\Enums\Ability;

/**
 * Gathers the deadlines of a person's courses from every module, soonest first.
 */
final readonly class Agenda
{
    /**
     * @param  iterable<ProvidesDeadlines>  $providers
     */
    public function __construct(#[Tag(ProvidesDeadlines::class)] private iterable $providers) {}

    /**
     * One query for each module and side: someone who only studies costs nothing for teaching.
     *
     * @param  list<OwnCourseData>  $courses
     * @return list<DeadlineData>
     */
    public function of(int $userId, array $courses, ?CarbonImmutable $from = null, ?CarbonImmutable $until = null): array
    {
        $studying = $this->ids($courses, fn (OwnCourseData $course): bool => $course->role === CourseRole::Student);
        $teaching = $this->ids($courses, fn (OwnCourseData $course): bool => $course->role->allows(Ability::ViewSubmissions));
        $deadlines = [];

        foreach ($this->providers as $provider) {
            $deadlines = [
                ...$deadlines,
                ...($studying === [] ? [] : $provider->ofStudent($userId, $studying, $from, $until)),
                ...($teaching === [] ? [] : $provider->ofTeacher($teaching, $from, $until)),
            ];
        }

        // The type and id keep things due at the same minute in the same order on every page.
        usort($deadlines, fn (DeadlineData $a, DeadlineData $b): int => [$a->at, $a->type, $a->id] <=> [$b->at, $b->type, $b->id]);

        return $deadlines;
    }

    /**
     * @param  list<OwnCourseData>  $courses
     * @param  callable(OwnCourseData): bool  $filter
     * @return list<int>
     */
    private function ids(array $courses, callable $filter): array
    {
        return array_values(array_map(fn (OwnCourseData $course): int => $course->id, array_filter($courses, $filter)));
    }
}
