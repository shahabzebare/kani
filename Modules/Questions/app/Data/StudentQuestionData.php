<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Modules\Questions\Enums\QuestionKind;
use Spatie\LaravelData\Data;

/**
 * A question as students get it. Nothing here may give away the answer.
 */
final class StudentQuestionData extends Data
{
    /**
     * @param  list<OptionData>  $options
     */
    public function __construct(
        public readonly int $versionId,
        public readonly QuestionKind $kind,
        public readonly string $text,
        public readonly array $options = [],
        /** Whether the options may be put in another order. */
        public readonly bool $canShuffle = false,
        public readonly ?int $minWords = null,
        public readonly ?int $maxWords = null,
        public readonly ?int $lines = null,
        public readonly ?string $template = null,
    ) {}
}
