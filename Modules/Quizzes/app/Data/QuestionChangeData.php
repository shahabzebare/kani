<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

use Modules\Quizzes\Enums\Correction;
use Spatie\LaravelData\Data;

/**
 * What a regrade does with one question. The name is kept, so that the history can be read later.
 */
final class QuestionChangeData extends Data
{
    public function __construct(
        public readonly int $questionId,
        public readonly Correction $correction,
        /** The version whose key counts from now on, for corrections that use one. */
        public readonly ?int $versionId,
        public readonly string $name,
        /** Its place in the quiz. Null for a question that was drawn at random. */
        public readonly ?int $number,
    ) {}
}
