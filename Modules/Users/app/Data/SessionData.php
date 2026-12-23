<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Spatie\LaravelData\Data;

/**
 * A place where a person is signed in.
 */
final class SessionData extends Data
{
    public function __construct(
        public readonly string $hash,
        public readonly ?string $browser,
        public readonly ?string $system,
        public readonly ?string $ip,
        public readonly string $lastActivityAt,
        public readonly bool $isCurrent,
    ) {}
}
