<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Modules\Courses\Data\CourseAccessData;

/**
 * A place whose late rules the signed-in person may change.
 */
final readonly class OpenLateRules
{
    public function __construct(
        public LateRulesPlace $place,
        public string $name,
        /** Null for a unit or the whole university. */
        public ?CourseAccessData $course = null,
    ) {}
}
