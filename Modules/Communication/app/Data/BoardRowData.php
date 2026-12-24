<?php

declare(strict_types=1);

namespace Modules\Communication\Data;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A discussion in the course's list.
 */
final class BoardRowData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly bool $isVisible,
        public readonly int $topics,
        public readonly int $newPosts,
        public readonly ?CarbonImmutable $lastPostAt,
        public readonly string $url,
    ) {}
}
