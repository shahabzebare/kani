<?php

declare(strict_types=1);

namespace Modules\Core\Data;

use Spatie\LaravelData\Data;

/**
 * What the page header shows about the signed-in user.
 */
final class CurrentUserData extends Data
{
    public function __construct(
        public readonly string $name,
        /** For a greeting. */
        public readonly string $givenName,
        public readonly string $initials,
        public readonly ?string $profileUrl,
        public readonly ?string $settingsUrl,
        public readonly ?string $logoutUrl,
    ) {}
}
