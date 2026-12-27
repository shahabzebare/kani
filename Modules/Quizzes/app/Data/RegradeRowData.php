<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

use Carbon\CarbonImmutable;
use Modules\Quizzes\Enums\RegradeStatus;
use Modules\Quizzes\Models\Regrade;
use Spatie\LaravelData\Data;

/**
 * A regrade in a list, or at the top of its own page.
 */
final class RegradeRowData extends Data
{
    /**
     * @param  list<QuestionChangeData>  $changes
     */
    public function __construct(
        public readonly int $id,
        public readonly RegradeStatus $status,
        public readonly string $reason,
        public readonly array $changes,
        public readonly ?RegradeSummaryData $summary,
        public readonly int $checks,
        public readonly bool $wasOutdated,
        /** Who applied it, or who asked for it before that. */
        public readonly ?string $author,
        public readonly CarbonImmutable $createdAt,
        public readonly ?CarbonImmutable $appliedAt,
    ) {}

    /**
     * @param  array<int, string>  $names  by user id
     */
    public static function of(Regrade $regrade, array $names): self
    {
        return new self(
            id: $regrade->id,
            status: $regrade->status,
            reason: $regrade->reason,
            changes: array_map(QuestionChangeData::from(...), $regrade->changes),
            summary: $regrade->summary === null ? null : RegradeSummaryData::from($regrade->summary),
            checks: $regrade->checks,
            wasOutdated: $regrade->was_outdated,
            author: $names[$regrade->confirmed_by ?? $regrade->requested_by ?? 0] ?? null,
            createdAt: $regrade->created_at,
            appliedAt: $regrade->applied_at,
        );
    }
}
