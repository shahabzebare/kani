<?php

declare(strict_types=1);

namespace Modules\Notifications\Data;

use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Enums\DeliveryStatus;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

final class DeliveryFilterData extends Data
{
    public function __construct(
        #[Max(100)]
        public readonly ?string $search = null,
        public readonly ?Channel $channel = null,
        public readonly ?DeliveryStatus $status = null,
        /** Shows what is older than this delivery. */
        #[Min(1)]
        public readonly ?int $before = null,
    ) {}
}
