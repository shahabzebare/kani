<?php

declare(strict_types=1);

namespace Modules\Sis\Data;

use Modules\Core\Enums\SyncProblemCode;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

final class ProblemFilterData extends Data
{
    public function __construct(
        public readonly ?SyncProblemCode $code = null,
        public readonly bool $ignored = false,
        #[Min(1)]
        public readonly int $page = 1,
    ) {}
}
