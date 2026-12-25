<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Modules\Quizzes\Data\RegradeSummaryData;

/**
 * Everything a regrade would do, worked out and not written anywhere yet.
 */
final readonly class RegradePlan
{
    /**
     * @param  list<StudentChange>  $students  those whose points change
     */
    public function __construct(
        public MarkingRules $rules,
        public CorrectedAnswers $answers,
        public float $sumMarks,
        public array $students,
        public RegradeSummaryData $summary,
    ) {}
}
