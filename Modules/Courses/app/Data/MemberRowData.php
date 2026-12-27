<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Carbon\CarbonImmutable;
use Modules\Courses\Enums\CourseRole;
use Spatie\LaravelData\Data;

final class MemberRowData extends Data
{
    /**
     * @param  list<string>  $groups  names, only for people who may see every group
     */
    public function __construct(
        /** The membership, not the person. */
        public readonly int $id,
        public readonly string $name,
        public readonly string $initials,
        public readonly CourseRole $role,
        public readonly bool $isSuspended,
        /** The next three are only for people who may see who is who. Classmates see names. */
        public readonly ?string $username,
        public readonly ?string $studentNumber,
        public readonly ?CarbonImmutable $lastAccessedAt,
        public readonly array $groups,
        /** Whether the reader may change or remove this person. */
        public readonly bool $canManage,
    ) {}
}
