<?php

declare(strict_types=1);

namespace Modules\Notifications\Data;

use Spatie\LaravelData\Data;

/**
 * A notification in words, in one person's language.
 */
final class MessageData extends Data
{
    public function __construct(
        public readonly string $title,
        public readonly string $text,
        /** Only for the app and email. */
        public readonly ?string $excerpt,
    ) {}
}
