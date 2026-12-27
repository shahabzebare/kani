<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Modules\Quizzes\Enums\Correction;

/**
 * Everything that teachers have corrected in one quiz.
 */
final readonly class MarkingRules
{
    /**
     * @param  array<int, MarkingRule>  $byVersion  keyed by the version that the student saw
     * @param  list<int>  $uncountedSlotIds
     */
    public function __construct(
        public array $byVersion = [],
        public array $uncountedSlotIds = [],
    ) {}

    public function correction(int $versionId, int $slotId): ?Correction
    {
        return in_array($slotId, $this->uncountedSlotIds, true) ? Correction::NotCounted : ($this->byVersion[$versionId]->correction ?? null);
    }

    /**
     * The version whose key decides.
     */
    public function gradedVersion(int $versionId): int
    {
        return $this->byVersion[$versionId]->gradedVersionId ?? $versionId;
    }
}
