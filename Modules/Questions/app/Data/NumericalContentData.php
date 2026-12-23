<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Spatie\LaravelData\Data;

final class NumericalContentData extends Data
{
    /**
     * @param  list<AcceptedNumberData>  $answers  the first one that matches decides
     * @param  list<UnitData>  $units  units an answer may carry; empty when it must be a number only
     */
    public function __construct(
        public readonly array $answers,
        public readonly array $units = [],
    ) {}
}
