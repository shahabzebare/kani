<?php

declare(strict_types=1);

namespace Modules\Quizzes\Exam;

use Modules\Questions\Enums\QuestionKind;

/**
 * The little that is needed to check an answer without asking PostgreSQL.
 */
final readonly class SheetQuestion
{
    /**
     * @param  list<string>  $optionIds  in the order this student sees
     */
    public function __construct(
        public int $position,
        public int $page,
        public int $versionId,
        public QuestionKind $kind,
        public array $optionIds,
        public float $maxMark,
    ) {}
}
