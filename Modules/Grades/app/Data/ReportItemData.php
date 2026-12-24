<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Carbon\CarbonImmutable;
use Modules\Grades\Enums\CellFlag;
use Spatie\LaravelData\Data;

/**
 * One mark as the student reads it.
 */
final class ReportItemData extends Data
{
    /**
     * @param  list<CellFlag>  $flags
     */
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly string $maxPoints,
        public readonly ?string $points,
        public readonly array $flags,
        public readonly bool $isExtraCredit,
        public readonly bool $countsTowardsTotal,
        /** What it gave to the course total, in course points. */
        public readonly ?string $contribution,
        public readonly ?string $feedback,
        /** Why it is excluded, when the teacher shows that. */
        public readonly ?string $reason,
        public readonly ?CarbonImmutable $releasedAt,
        /** False only for teachers, who also see what students don't. */
        public readonly bool $isShown,
    ) {}
}
