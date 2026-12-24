<?php

declare(strict_types=1);

namespace Modules\Communication\Data;

use Spatie\LaravelData\Data;

/**
 * The post that a reply answers.
 */
final class QuotedPostData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $author,
        /** Null when the post was deleted. */
        public readonly ?string $excerpt,
    ) {}
}
