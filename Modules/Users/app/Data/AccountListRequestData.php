<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Modules\Users\Enums\AccountFilter;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

final class AccountListRequestData extends Data
{
    public function __construct(
        #[Max(100)]
        public readonly ?string $search = null,
        public readonly AccountFilter $filter = AccountFilter::All,
        public readonly ?int $unit = null,
        #[Min(1), Max(100_000)]
        public readonly int $page = 1,
    ) {}
}
