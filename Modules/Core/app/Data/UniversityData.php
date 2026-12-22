<?php

declare(strict_types=1);

namespace Modules\Core\Data;

use Spatie\LaravelData\Data;

final class UniversityData extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $logoUrl,
    ) {}
}
