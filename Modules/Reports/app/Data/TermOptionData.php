<?php

declare(strict_types=1);

namespace Modules\Reports\Data;

use Spatie\LaravelData\Data;

final class TermOptionData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
    ) {}
}
