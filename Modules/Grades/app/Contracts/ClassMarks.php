<?php

declare(strict_types=1);

namespace Modules\Grades\Contracts;

use Modules\Grades\Data\ClassMarksData;
use Modules\Grades\Enums\TotalKind;

/**
 * The marks of everybody who studies in a course now, as the gradebook shows them to teachers.
 *
 * It includes what students can't see yet, so ask for Ability::ViewGradebook in the course first.
 */
interface ClassMarks
{
    /**
     * Null while the course has no gradebook.
     */
    public function total(int $courseId, TotalKind $kind): ?ClassMarksData;

    /**
     * Null also when the course has no such column.
     */
    public function column(int $courseId, int $columnId): ?ClassMarksData;
}
