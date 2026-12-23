<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Spatie\LaravelData\Data;

final class AcceptedTextData extends Data
{
    public function __construct(
        /** Plain text. "*" stands for any text, "\*" for a star. */
        public readonly string $text,
        public readonly float $fraction = 1.0,
        public readonly ?string $feedback = null,
    ) {}
}
