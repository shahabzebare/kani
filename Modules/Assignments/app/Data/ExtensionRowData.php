<?php

declare(strict_types=1);

namespace Modules\Assignments\Data;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * An extension in the teacher's list.
 */
final class ExtensionRowData extends Data
{
    public function __construct(
        public readonly int $id,
        /** Null for a group. */
        public readonly ?int $studentId,
        public readonly ?int $groupId,
        /** Of the student or the group. */
        public readonly string $name,
        /** Null for a group. */
        public readonly ?string $initials,
        public readonly ?string $studentNumber,
        public readonly CarbonImmutable $dueAt,
        /** The same date for the form. */
        public readonly string $dueAtLocal,
        public readonly string $reason,
        public readonly ?string $savedBy,
        public readonly CarbonImmutable $savedAt,
    ) {}
}
