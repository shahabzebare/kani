<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Timezone;
use Spatie\LaravelData\Data;

/**
 * What people change on their own account. Staff change names and numbers.
 */
final class ProfileChangeData extends Data
{
    public function __construct(
        #[Max(30)]
        public readonly ?string $phone,
        /** Null follows the university's time zone. */
        #[Timezone]
        public readonly ?string $timezone,
    ) {}
}
