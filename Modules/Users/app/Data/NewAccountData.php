<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Spatie\LaravelData\Data;

final class NewAccountData extends Data
{
    public function __construct(
        public readonly int $id,
        /** Null when the person got a link instead. */
        public readonly ?string $temporaryPassword,
    ) {}
}
