<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Modules\Core\Enums\Locale;
use Spatie\LaravelData\Data;

final class UserContactData extends Data
{
    public function __construct(
        public readonly int $id,
        /** In the person's own language. */
        public readonly string $name,
        public readonly Locale $locale,
        public readonly string $timeZone,
        /** Null when there is none or it is not confirmed. */
        public readonly ?string $email,
        /** In the form "+9647501234567". Null when there is none or it is not confirmed. */
        public readonly ?string $phone,
    ) {}
}
