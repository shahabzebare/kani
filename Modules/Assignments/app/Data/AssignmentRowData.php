<?php

declare(strict_types=1);

namespace Modules\Assignments\Data;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * One assignment in the list of a course, for the people who grade it.
 */
final class AssignmentRowData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly bool $isVisible,
        public readonly ?CarbonImmutable $dueAt,
        public readonly int $submitted,
        public readonly int $needsGrading,
        public readonly string $url,
    ) {}
}
