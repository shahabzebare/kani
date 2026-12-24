<?php

declare(strict_types=1);

namespace Modules\Sis\Data;

use Spatie\LaravelData\Data;

/**
 * Removals that wait for approval: those of one course, or all accounts together.
 */
final class HeldGroupData extends Data
{
    public function __construct(
        /** Null for the accounts. */
        public readonly ?int $courseId,
        public readonly ?string $course,
        public readonly int $people,
    ) {}
}
