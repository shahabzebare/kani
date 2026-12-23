<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

final class SignInData extends Data
{
    public function __construct(
        #[Max(255)]
        public readonly string $identifier,
        #[Max(500)]
        public readonly string $password,
    ) {}
}
