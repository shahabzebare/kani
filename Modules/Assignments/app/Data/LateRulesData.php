<?php

declare(strict_types=1);

namespace Modules\Assignments\Data;

use Modules\Assignments\Enums\LateRulesScope;
use Spatie\LaravelData\Data;

/**
 * Late rules and where they were set.
 */
final class LateRulesData extends Data
{
    /**
     * @param  list<LateStepData>  $steps  from early to late
     */
    public function __construct(
        public readonly LateRulesScope $scope,
        /** The unit's name for rules of a unit, otherwise null. */
        public readonly ?string $unit,
        public readonly array $steps,
    ) {}
}
