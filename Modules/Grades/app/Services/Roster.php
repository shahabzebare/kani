<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Modules\Courses\Contracts\CourseMembers;
use Modules\Courses\Enums\CourseRole;
use Modules\Grades\Models\GradeEntry;
use Modules\Grades\Models\GradeItem;

/**
 * The students of a gradebook.
 */
final readonly class Roster
{
    public function __construct(private CourseMembers $members) {}

    /**
     * Those who take part now.
     *
     * @return list<int>
     */
    public function activeIds(int $courseId): array
    {
        return $this->members->activeIds($courseId, CourseRole::Student);
    }

    /**
     * Also everyone who left or is suspended and has something in a column. Their totals stay right for the day they
     * come back.
     *
     * @return list<int>
     */
    public function everyone(int $courseId): array
    {
        $marked = GradeEntry::query()
            ->whereIn('grade_item_id', GradeItem::query()->inCourse($courseId)->select('id'))
            ->distinct()->get(['user_id'])
            ->map(fn (GradeEntry $entry): int => $entry->user_id)->all();

        return array_values(array_unique([...$this->activeIds($courseId), ...$marked]));
    }
}
