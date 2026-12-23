<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Carbon\CarbonImmutable;
use Modules\Grades\Enums\GradeEventType;
use Spatie\LaravelData\Data;

final class HistoryLineData extends Data
{
    /**
     * @param  list<HistoryChangeData>  $changes
     */
    public function __construct(
        public readonly int $id,
        public readonly CarbonImmutable $at,
        public readonly GradeEventType $type,
        /** The student. Null for a change of the gradebook itself. */
        public readonly ?string $student,
        /** The column or category. Empty for an activity that is deleted for good. */
        public readonly ?string $part,
        /** Null when no person did it. */
        public readonly ?string $actor,
        /** "gradebook", "schedule" or the activity, such as "quiz". */
        public readonly string $source,
        public readonly ?string $reason,
        public readonly array $changes,
    ) {}
}
