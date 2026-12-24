<?php

declare(strict_types=1);

namespace Modules\Notifications\Data;

use Spatie\LaravelData\Data;

final class TypeSwitchData extends Data
{
    public function __construct(
        public readonly string $type,
        public readonly bool $enabled,
    ) {}
}
