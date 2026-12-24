<?php

declare(strict_types=1);

namespace Modules\Courses\Contracts;

use Modules\Courses\Data\WaitingWorkData;

/**
 * Tells which work of students waits for a person to grade it.
 *
 * Tag the implementation with this interface's name in the module's service provider. It may cost one query, whatever
 * the number of courses.
 */
interface ProvidesWaitingWork
{
    /**
     * @param  non-empty-list<int>  $courseIds  where the reader may grade
     * @return list<WaitingWorkData> only activities where something waits
     */
    public function waiting(array $courseIds): array;
}
