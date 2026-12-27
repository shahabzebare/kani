<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

use Modules\Questions\Data\AnswerKeyData;
use Modules\Questions\Data\StudentQuestionData;
use Modules\Questions\Enums\AnswerResult;
use Modules\Quizzes\Enums\Correction;
use Spatie\LaravelData\Data;

/**
 * An answered question. What this person may not see is null.
 */
final class ReviewQuestionData extends Data
{
    /**
     * @param  array<string, mixed>|null  $answer
     * @param  list<string>  $feedback  cleaned HTML
     */
    public function __construct(
        public readonly int $position,
        public readonly StudentQuestionData $question,
        public readonly ?array $answer,
        public readonly bool $isFlagged,
        public readonly ?float $maxMark,
        public readonly ?float $mark,
        public readonly ?AnswerResult $result,
        public readonly array $feedback,
        public readonly ?string $generalFeedback,
        public readonly ?string $comment,
        public readonly ?AnswerKeyData $key,
        /** For the person who marks. */
        public readonly ?int $revision,
        public readonly bool $isManual,
        /** What a teacher corrected after the quiz. Never "original". */
        public readonly ?Correction $correction = null,
    ) {}
}
