<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Modules\Assignments\Models\Assignment;
use Modules\Courses\Data\ContentItemData;
use Modules\Courses\Data\CourseAccessData;

/**
 * An assignment that the signed-in person may open. For a student it has their own dates.
 */
final readonly class OpenAssignment
{
    public function __construct(
        public Assignment $assignment,
        public ContentItemData $item,
        public CourseAccessData $course,
        /** The dates are later than those of the class, for the student whose dates they are. */
        public bool $isExtended = false,
    ) {}
}
