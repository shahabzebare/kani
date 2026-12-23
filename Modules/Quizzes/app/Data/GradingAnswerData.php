<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

use Spatie\LaravelData\Data;

final class GradingAnswerData extends Data
{
    public function __construct(
        public readonly int $attemptId,
        /** Null while names are hidden. */
        public readonly ?string $name,
        /** The same for everyone who marks, so two people can talk about "answer 4F2A". */
        public readonly string $code,
        public readonly ReviewQuestionData $answer,
    ) {}
}
