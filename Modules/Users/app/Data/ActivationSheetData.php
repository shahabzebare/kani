<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Spatie\LaravelData\Data;

final class ActivationSheetData extends Data
{
    public function __construct(
        public readonly int $number,
        public readonly ?string $unit,
        public readonly int $people,
        public readonly int $activated,
        public readonly int $prints,
        public readonly ?string $printedAt,
        public readonly string $printUrl,
    ) {}
}
