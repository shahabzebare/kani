<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * Everything about one mark, for the dialog where a teacher changes how it counts.
 */
final class EntryDetailsData extends Data
{
    /**
     * @param  list<HistoryLineData>  $history  the latest changes
     */
    public function __construct(
        public readonly CellData $cell,
        public readonly bool $isManual,
        public readonly bool $isLocked,
        public readonly ?string $activityPoints,
        public readonly ?string $overrideReason,
        public readonly ?string $overriddenBy,
        public readonly ?CarbonImmutable $overriddenAt,
        public readonly ?string $excludedReason,
        public readonly bool $isReasonVisible,
        public readonly ?string $withheldReason,
        public readonly ?string $feedback,
        public readonly array $history,
    ) {}
}
