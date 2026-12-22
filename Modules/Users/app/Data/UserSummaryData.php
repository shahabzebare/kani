<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Spatie\LaravelData\Data;

/**
 * A user as other modules see them.
 */
final class UserSummaryData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $username,
        public readonly string $name,
    ) {}
}
