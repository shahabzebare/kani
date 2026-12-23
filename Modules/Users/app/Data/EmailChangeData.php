<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Spatie\LaravelData\Attributes\Validation\Email;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

final class EmailChangeData extends Data
{
    public function __construct(
        #[Email, Max(255)]
        public readonly string $email,
        #[Max(500)]
        public readonly string $currentPassword,
    ) {}
}
