<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Modules\Courses\Enums\CourseRole;
use Spatie\LaravelData\Data;

final class MemberChangeData extends Data
{
    public function __construct(
        public readonly ?CourseRole $role = null,
        /** True stops a person from opening the course and keeps their work. */
        public readonly ?bool $isSuspended = null,
    ) {}
}
