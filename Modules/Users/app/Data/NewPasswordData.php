<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Same;
use Spatie\LaravelData\Data;

final class NewPasswordData extends Data
{
    public function __construct(
        #[Max(500)]
        public readonly string $password,
        #[Same('password')]
        public readonly string $passwordAgain,
        /** Asked for when a signed-in person changes their own password. */
        #[Max(500)]
        public readonly ?string $currentPassword = null,
    ) {}
}
