<?php

declare(strict_types=1);

namespace Modules\Assignments\Data;

use Carbon\CarbonImmutable;
use Modules\Files\Data\FileData;
use Spatie\LaravelData\Data;

/**
 * A grade with its feedback.
 */
final class GradeData extends Data
{
    /**
     * @param  list<FileData>  $files
     */
    public function __construct(
        public readonly int $version,
        /** Before the late penalty. */
        public readonly ?float $points,
        public readonly float $penaltyPercent,
        public readonly float $penaltyPoints,
        public readonly int $lateBySeconds,
        public readonly ?float $finalPoints,
        public readonly ?string $feedback,
        public readonly array $files,
        public readonly ?string $gradedBy,
        public readonly ?CarbonImmutable $gradedAt,
        public readonly ?CarbonImmutable $releasedAt,
    ) {}
}
