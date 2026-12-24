<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Modules\Questions\Enums\ImportItemStatus;
use Modules\Questions\Enums\QuestionKind;
use Spatie\LaravelData\Data;

/**
 * One question of a file, as the teacher looks through it.
 */
final class ImportItemData extends Data
{
    /**
     * @param  list<array{code: string, params: array<string, string>}>  $notes
     */
    public function __construct(
        public readonly int $id,
        public readonly int $position,
        public readonly int $line,
        /** As Moodle calls it. */
        public readonly string $sourceType,
        public readonly ?QuestionKind $kind,
        public readonly string $name,
        public readonly ?string $category,
        public readonly ImportItemStatus $status,
        public readonly bool $isWanted,
        public readonly array $notes,
        /** Null when it can't be imported, and once the import is over. */
        public readonly ?StudentQuestionData $question,
        public readonly ?AnswerKeyData $answerKey,
        public readonly ?int $duplicateOf,
        public readonly ?int $questionId,
    ) {}
}
