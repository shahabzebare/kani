<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Carbon\CarbonImmutable;
use Modules\Grades\Enums\ActivityMarkStatus;
use Spatie\LaravelData\Data;

/**
 * The current mark of one student in an activity.
 */
final class ActivityMarkData extends Data
{
    public function __construct(
        public readonly int $userId,
        /** A decimal such as "7.25", with penalties already taken off. Null when there is no mark, or no longer one. */
        public readonly ?string $points,
        public readonly ActivityMarkStatus $status = ActivityMarkStatus::Final,
        /** When the activity showed the mark to the student. Null while it hasn't. */
        public readonly ?CarbonImmutable $releasedAt = null,
    ) {}
}
