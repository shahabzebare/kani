<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Spatie\LaravelData\Data;

final class StudentMarkData extends Data
{
    public function __construct(
        public readonly int $userId,
        /** Not rounded, so that averages are right. */
        public readonly float $percent,
        /** The place of the letter in ClassMarksData::$bands. Null below the lowest letter. */
        public readonly ?int $band,
        /** Null where there is no pass mark. */
        public readonly ?bool $isPass,
    ) {}
}
