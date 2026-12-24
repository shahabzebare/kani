<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Same;
use Spatie\LaravelData\Data;

/**
 * The code from a slip and the password its owner chose.
 */
final class ActivationCodeData extends Data
{
    public function __construct(
        #[Max(100)]
        public readonly string $code,
        #[Max(500)]
        public readonly string $password,
        #[Same('password')]
        public readonly string $passwordAgain,
    ) {}
}
