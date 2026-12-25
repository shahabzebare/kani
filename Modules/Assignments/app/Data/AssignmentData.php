<?php

declare(strict_types=1);

namespace Modules\Assignments\Data;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * An assignment as its own pages show it.
 */
final class AssignmentData extends Data
{
    /**
     * @param  list<string>  $allowedExtensions
     */
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly bool $isVisible,
        public readonly ?CarbonImmutable $opensAt,
        public readonly ?CarbonImmutable $dueAt,
        public readonly ?CarbonImmutable $cutoffAt,
        /** The dates are those of a student with more time than the class. */
        public readonly bool $isExtended,
        public readonly bool $acceptsFiles,
        public readonly bool $acceptsText,
        public readonly int $maxFiles,
        public readonly int $maxFileBytes,
        public readonly array $allowedExtensions,
        public readonly ?int $wordLimit,
        public readonly bool $requireSubmit,
        public readonly bool $requireStatement,
        /** Null when there is feedback and no grade. */
        public readonly ?float $maxPoints,
        /** The gradebook keeps the grades as they are. */
        public readonly bool $gradesAreFinal,
        /** Null when late work loses nothing. */
        public readonly ?LateRulesData $lateRules,
    ) {}
}
