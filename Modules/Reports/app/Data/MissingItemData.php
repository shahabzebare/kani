<?php

declare(strict_types=1);

namespace Modules\Reports\Data;

use Modules\Reports\Enums\MissingState;
use Spatie\LaravelData\Data;

final class MissingItemData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly MissingState $state,
    ) {}
}
