<?php

declare(strict_types=1);

namespace Modules\Sis\Data;

use Spatie\LaravelData\Data;

final class ProblemChangeData extends Data
{
    public function __construct(public readonly bool $ignored) {}
}
