<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Modules\Questions\Enums\Scoring;
use Spatie\LaravelData\Data;

/**
 * What a single or multiple choice question holds besides its text.
 */
final class ChoiceContentData extends Data
{
    /**
     * @param  list<ChoiceData>  $choices
     */
    public function __construct(
        public readonly array $choices,
        public readonly bool $shuffle = true,
        public readonly Scoring $scoring = Scoring::Partial,
    ) {}
}
