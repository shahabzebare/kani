<?php

declare(strict_types=1);

namespace Modules\Grades\Listeners;

use Modules\Courses\Events\CourseMembersAdded;
use Modules\Courses\Events\RecycleBinChanged;
use Modules\Grades\Models\Gradebook;
use Modules\Grades\Services\Gradebooks;

/**
 * New members need totals, and an activity in the recycle bin leaves them.
 */
final readonly class QueueTotals
{
    public function __construct(private Gradebooks $gradebooks) {}

    public function handle(CourseMembersAdded|RecycleBinChanged $event): void
    {
        if (Gradebook::query()->whereKey($event->courseId)->exists()) {
            $this->gradebooks->changed($event->courseId);
        }
    }
}
