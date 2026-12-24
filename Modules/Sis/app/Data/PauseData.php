<?php

declare(strict_types=1);

namespace Modules\Sis\Data;

use Spatie\LaravelData\Data;

final class PauseData extends Data
{
    public function __construct(public readonly bool $paused) {}
}
