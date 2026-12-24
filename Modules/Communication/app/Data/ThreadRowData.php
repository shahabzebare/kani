<?php

declare(strict_types=1);

namespace Modules\Communication\Data;

use Carbon\CarbonImmutable;
use Modules\Users\Data\UserSummaryData;
use Spatie\LaravelData\Data;

/**
 * A topic in the list of a discussion.
 */
final class ThreadRowData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly ?UserSummaryData $author,
        public readonly int $replies,
        public readonly int $newPosts,
        public readonly CarbonImmutable $lastPostAt,
        public readonly ?UserSummaryData $lastPostBy,
        public readonly bool $isPinned,
        public readonly bool $isLocked,
        public readonly string $url,
    ) {}
}
