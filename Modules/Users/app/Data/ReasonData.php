<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

final class ReasonData extends Data
{
    public function __construct(
        #[Max(500)]
        public readonly string $reason,
    ) {}
}
