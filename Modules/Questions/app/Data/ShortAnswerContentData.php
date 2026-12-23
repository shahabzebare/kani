<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Modules\Questions\Enums\TextMatching;
use Spatie\LaravelData\Data;

final class ShortAnswerContentData extends Data
{
    /**
     * @param  list<AcceptedTextData>  $answers  the first one that matches decides
     */
    public function __construct(
        public readonly array $answers,
        public readonly bool $caseSensitive = false,
        public readonly TextMatching $matching = TextMatching::Standard,
    ) {}
}
