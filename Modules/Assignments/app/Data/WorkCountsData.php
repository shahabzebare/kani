<?php

declare(strict_types=1);

namespace Modules\Assignments\Data;

use Spatie\LaravelData\Data;

/**
 * How much of an assignment is handed in and waiting.
 */
final class WorkCountsData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly int $submitted,
        public readonly int $needsGrading,
    ) {}
}
