<?php

declare(strict_types=1);

namespace Modules\Sis\Data;

use Modules\Sis\Enums\SyncEntity;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

final class ChangeFilterData extends Data
{
    public function __construct(
        public readonly ?SyncEntity $entity = null,
        #[Min(1)]
        public readonly int $page = 1,
    ) {}
}
