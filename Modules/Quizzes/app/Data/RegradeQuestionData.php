<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

use Modules\Questions\Enums\QuestionKind;
use Modules\Quizzes\Enums\Correction;
use Modules\Quizzes\Enums\VersionProblem;
use Spatie\LaravelData\Data;

/**
 * A question that students have met in a quiz, and what can be done about it.
 */
final class RegradeQuestionData extends Data
{
    /**
     * @param  list<Correction>  $options
     */
    public function __construct(
        public readonly int $id,
        /** Its place in the quiz. Null for a question that was drawn at random. */
        public readonly ?int $number,
        public readonly string $name,
        public readonly QuestionKind $kind,
        public readonly string $editUrl,
        /** Marked attempts with this question. */
        public readonly int $answers,
        /** What was corrected before. */
        public readonly ?Correction $correction,
        public readonly array $options,
        /** The newest version, which "version" and "either" use. */
        public readonly ?int $versionId,
        public readonly ?int $version,
        /** Why the newest version can't be used for the old answers. */
        public readonly ?VersionProblem $problem,
        /** Changed in the bank since students answered it, and nothing has been decided about that. */
        public readonly bool $isOutdated,
    ) {}
}
