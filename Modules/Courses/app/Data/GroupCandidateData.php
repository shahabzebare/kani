<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Modules\Courses\Enums\CourseRole;
use Spatie\LaravelData\Data;

/**
 * Somebody in the course who isn't in a group yet.
 */
final class GroupCandidateData extends Data
{
    public function __construct(
        /** The membership, not the person. */
        public readonly int $id,
        public readonly string $name,
        public readonly string $initials,
        public readonly CourseRole $role,
        public readonly string $username,
        public readonly ?string $studentNumber,
        /** Whether the person is in another group. */
        public readonly bool $hasGroup,
    ) {}
}
