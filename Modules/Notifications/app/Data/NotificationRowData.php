<?php

declare(strict_types=1);

namespace Modules\Notifications\Data;

use Modules\Notifications\Enums\Category;
use Modules\Notifications\Enums\Priority;
use Spatie\LaravelData\Data;

final class NotificationRowData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly string $text,
        public readonly ?string $excerpt,
        /** Null for a type that no longer exists. */
        public readonly ?Category $category,
        public readonly Priority $priority,
        public readonly string $createdAt,
        public readonly bool $isRead,
        /** Marks it as read and goes on to its page. */
        public readonly string $url,
        /** Switches the course's messages off or on. Null when it is about no course. */
        public readonly ?string $muteUrl,
        public readonly bool $isMuted,
    ) {}
}
