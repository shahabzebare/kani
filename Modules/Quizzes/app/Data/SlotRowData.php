<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

use Modules\Questions\Enums\QuestionKind;
use Spatie\LaravelData\Data;

/**
 * One place in a quiz, for the person who arranges it.
 */
final class SlotRowData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly ?int $questionId,
        public readonly ?int $categoryId,
        public readonly bool $withSubcategories,
        /** Of the question, or of the category. */
        public readonly string $name,
        public readonly ?QuestionKind $kind,
        /** False for a question that is only a draft. */
        public readonly bool $isReady,
        public readonly float $maxMark,
    ) {}
}
