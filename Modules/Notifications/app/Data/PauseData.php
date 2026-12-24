<?php

declare(strict_types=1);

namespace Modules\Notifications\Data;

use Spatie\LaravelData\Attributes\Validation\In;
use Spatie\LaravelData\Data;

final class PauseData extends Data
{
    public function __construct(
        /** Null ends the pause. */
        #[In(['1', '3', '7'])]
        public readonly ?int $days,
    ) {}
}
