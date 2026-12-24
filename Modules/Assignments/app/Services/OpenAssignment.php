<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Modules\Assignments\Models\Assignment;
use Modules\Courses\Data\ContentItemData;
use Modules\Courses\Data\CourseAccessData;

/**
 * An assignment that the signed-in person may open.
 */
final readonly class OpenAssignment
{
    public function __construct(
        public Assignment $assignment,
        public ContentItemData $item,
        public CourseAccessData $course,
    ) {}
}
