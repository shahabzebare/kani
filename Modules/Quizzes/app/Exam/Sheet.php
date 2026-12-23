<?php

declare(strict_types=1);

namespace Modules\Quizzes\Exam;

use Modules\Questions\Enums\QuestionKind;

/**
 * What stays the same during an attempt.
 */
final readonly class Sheet
{
    /**
     * @param  array<int, SheetQuestion>  $questions  keyed by position
     * @param  list<string>  $networks  empty: from anywhere
     */
    public function __construct(
        public string $tokenHash,
        public array $questions,
        public array $networks,
    ) {}

    /**
     * @param  array<int, SheetQuestion>  $questions
     */
    public static function encode(array $questions): string
    {
        return json_encode(array_map(
            fn (SheetQuestion $question): array => [$question->position, $question->page, $question->versionId, $question->kind->value, $question->optionIds, $question->maxMark],
            array_values($questions),
        ), JSON_THROW_ON_ERROR);
    }

    public static function decode(string $tokenHash, string $questions, string $networks): self
    {
        $decoded = [];

        /** @var list<array{int, int, int, string, list<string>, float|int}> $rows */
        $rows = json_decode($questions, true, flags: JSON_THROW_ON_ERROR);

        foreach ($rows as [$position, $page, $versionId, $kind, $optionIds, $maxMark]) {
            $decoded[$position] = new SheetQuestion($position, $page, $versionId, QuestionKind::from($kind), $optionIds, (float) $maxMark);
        }

        return new self($tokenHash, $decoded, array_values(array_filter(explode(',', $networks))));
    }
}
