<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Modules\Questions\Enums\QuestionKind;
use Spatie\LaravelData\Data;

/**
 * What only teachers may see of a question, and students when the quiz lets them review it.
 */
final class AnswerKeyData extends Data
{
    /**
     * @param  list<string>  $correctOptions  ids of the right options
     * @param  list<string>  $acceptedTexts  the answers worth the full mark, as plain text
     */
    public function __construct(
        public readonly int $versionId,
        public readonly QuestionKind $kind,
        public readonly string $name,
        public readonly array $correctOptions,
        public readonly array $acceptedTexts,
        public readonly ?string $generalFeedback,
        public readonly ?string $graderInfo,
    ) {}

    /**
     * Without what is only for staff.
     */
    public function forStudent(): self
    {
        return new self($this->versionId, $this->kind, '', $this->correctOptions, $this->acceptedTexts, $this->generalFeedback, null);
    }
}
