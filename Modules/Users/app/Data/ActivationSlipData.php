<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Spatie\LaravelData\Data;

/**
 * One slip of paper. The only place where the code can be read.
 */
final class ActivationSlipData extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly string $username,
        public readonly string $code,
    ) {}
}
