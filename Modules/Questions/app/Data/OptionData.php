<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Spatie\LaravelData\Data;

final class OptionData extends Data
{
    public function __construct(
        public readonly string $id,
        /** Cleaned HTML. Empty for true and false, which the page names in the reader's language. */
        public readonly string $text,
    ) {}
}
