<?php

declare(strict_types=1);

namespace Modules\Sis\Data;

use SensitiveParameter;

/**
 * Where a student system is and the key to read it.
 */
final readonly class SystemAddress
{
    public function __construct(
        public string $baseUrl,
        #[SensitiveParameter]
        public string $apiKey,
    ) {}
}
