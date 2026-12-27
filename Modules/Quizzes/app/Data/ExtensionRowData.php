<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * An extension in the teacher's list. What is null is as for the class.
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
        public readonly ?CarbonImmutable $opensAt,
        public readonly ?CarbonImmutable $closesAt,
        /** The same times for the form. */
        public readonly ?string $opensAtLocal,
        public readonly ?string $closesAtLocal,
        public readonly ?int $extraMinutes,
        public readonly string $reason,
        public readonly ?string $savedBy,
        public readonly CarbonImmutable $savedAt,
    ) {}
}
