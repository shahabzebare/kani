<?php

declare(strict_types=1);

namespace Modules\Notifications\Data;

use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

final class InboxFilterData extends Data
{
    public function __construct(
        public readonly bool $unread = false,
        /** Shows what is older than this notification. */
        #[Min(1)]
        public readonly ?int $before = null,
    ) {}
}
