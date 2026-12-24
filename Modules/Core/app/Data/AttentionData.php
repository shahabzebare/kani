<?php

declare(strict_types=1);

namespace Modules\Core\Data;

use Modules\Core\Enums\AttentionTone;
use Spatie\LaravelData\Data;

/**
 * One thing for the people who run the site, with the page where they can deal with it.
 */
final class AttentionData extends Data
{
    public function __construct(
        /** Unique on the page, such as "sis.held". */
        public readonly string $key,
        public readonly AttentionTone $tone,
        /** Translated, like the other texts. */
        public readonly string $title,
        public readonly string $text,
        public readonly string $url,
        /** What the link says. */
        public readonly string $action,
    ) {}
}
