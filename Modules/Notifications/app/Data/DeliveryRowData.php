<?php

declare(strict_types=1);

namespace Modules\Notifications\Data;

use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Enums\DeliveryStatus;
use Spatie\LaravelData\Data;

final class DeliveryRowData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $person,
        public readonly string $username,
        /** The name of the kind of notification. */
        public readonly string $about,
        public readonly Channel $channel,
        public readonly DeliveryStatus $status,
        /** Translated. */
        public readonly ?string $reason,
        public readonly string $createdAt,
        public readonly ?string $sentAt,
        public readonly ?string $readAt,
    ) {}
}
