<?php

declare(strict_types=1);

namespace Modules\Questions\Import;

use Modules\Questions\Enums\QuestionKind;

/**
 * A question as it was read from a file. Nothing about it is checked yet.
 */
final readonly class SourceQuestion
{
    /**
     * @param  string  $type  as Moodle calls it
     * @param  QuestionKind|null  $kind  null when it can't be imported; the notes say why
     * @param  array<string, mixed>  $content  what the question form sends, with a SourceText wherever HTML belongs
     * @param  list<string>  $tags
     */
    public function __construct(
        public int $line,
        public string $type,
        public ?QuestionKind $kind,
        public ?string $name,
        public SourceText $text,
        public Notes $notes,
        public bool $isBroken = false,
        public array $content = [],
        public ?SourceText $feedback = null,
        public float|string $mark = 1.0,
        public bool $isDraft = false,
        public ?string $idNumber = null,
        public array $tags = [],
    ) {}
}
