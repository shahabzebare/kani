<?php

declare(strict_types=1);

namespace Modules\Dashboard\Services;

use Illuminate\Container\Attributes\Tag;
use Modules\Courses\Contracts\ProvidesWaitingWork;
use Modules\Courses\Data\OwnCourseData;
use Modules\Courses\Data\WaitingWorkData;
use Modules\Dashboard\Data\ToGradeData;
use Modules\Users\Enums\Ability;

/**
 * The work that waits for a person's grades in all their courses, the longest wait first.
 */
final readonly class ToGrade
{
    /**
     * @param  iterable<ProvidesWaitingWork>  $providers
     */
    public function __construct(#[Tag(ProvidesWaitingWork::class)] private iterable $providers) {}

    /**
     * @param  list<OwnCourseData>  $courses
     * @return list<ToGradeData>
     */
    public function of(array $courses): array
    {
        $codes = [];

        foreach ($courses as $course) {
            if ($course->role->allows(Ability::GradeAssignments)) {
                $codes[$course->id] = $course->code;
            }
        }

        if ($codes === []) {
            return [];
        }

        $work = [];

        foreach ($this->providers as $provider) {
            $work = [...$work, ...$provider->waiting(array_keys($codes))];
        }

        usort($work, fn (WaitingWorkData $a, WaitingWorkData $b): int => [$a->since, $a->id] <=> [$b->since, $b->id]);

        return array_map(fn (WaitingWorkData $row): ToGradeData => new ToGradeData(
            key: "{$row->type}-{$row->id}",
            courseCode: $codes[$row->courseId],
            title: $row->title,
            url: $row->url,
            count: $row->count,
            since: $row->since->toIso8601String(),
        ), $work);
    }
}
