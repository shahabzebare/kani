<?php

declare(strict_types=1);

namespace Modules\Communication\Services;

use Modules\Communication\Models\Announcement;
use Modules\Courses\Data\CourseAccessData;

/**
 * An announcement that a person may read.
 */
final readonly class OpenAnnouncement
{
    public function __construct(
        public Announcement $announcement,
        /** Null outside courses. */
        public ?CourseAccessData $course,
        public bool $canEdit,
    ) {}
}
