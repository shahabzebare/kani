<?php

declare(strict_types=1);

namespace Modules\Assignments\Data;

use Spatie\LaravelData\Data;

/**
 * A place that can have late rules, in the list for the course office.
 */
final class LateRulesPlaceData extends Data
{
    public function __construct(
        /** Null for the whole university. */
        public readonly ?string $unit,
        /** 0 for the university, 1 for a college, 2 for a department in it. */
        public readonly int $depth,
        /** False when the rules of the place above apply. */
        public readonly bool $hasRules,
        public readonly string $url,
    ) {}
}
