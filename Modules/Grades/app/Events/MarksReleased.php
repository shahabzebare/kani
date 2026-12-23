<?php

declare(strict_types=1);

namespace Modules\Grades\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * These students can now see their mark in a column.
 */
final readonly class MarksReleased implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    /**
     * @param  list<int>  $userIds
     */
    public function __construct(
        public int $courseId,
        public int $gradeItemId,
        /** Null for a column that a teacher made by hand. */
        public ?int $contentItemId,
        public array $userIds,
    ) {}
}
