<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

use Carbon\CarbonImmutable;
use Modules\Quizzes\Enums\AttemptState;
use Modules\Quizzes\Enums\SubmittedBy;
use Spatie\LaravelData\Data;

/**
 * An attempt in a list.
 */
final class AttemptRowData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly int $number,
        public readonly AttemptState $state,
        public readonly CarbonImmutable $startedAt,
        public readonly ?CarbonImmutable $submittedAt,
        public readonly ?SubmittedBy $submittedBy,
        public readonly ?string $receipt,
        /** In points of the gradebook. Null when there is none, or this person may not see it yet. */
        public readonly ?float $points,
        public readonly bool $isCounted,
        public readonly bool $canReview,
    ) {}
}
