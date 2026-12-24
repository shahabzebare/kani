<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Modules\Users\Enums\ActivationAudience;
use Spatie\LaravelData\Data;

final class ActivationRunData extends Data
{
    public function __construct(
        public readonly string $url,
        /** The unit or course. Null for the whole university. */
        public readonly ?string $name,
        public readonly ActivationAudience $audience,
        public readonly int $people,
        /** Those who have a password now, however they got it. */
        public readonly int $activated,
        public readonly int $days,
        public readonly ?string $createdBy,
        public readonly string $createdAt,
    ) {}
}
