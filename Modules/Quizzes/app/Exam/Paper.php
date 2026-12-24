<?php

declare(strict_types=1);

namespace Modules\Quizzes\Exam;

use Modules\Questions\Contracts\QuestionEngine;
use Modules\Questions\Data\OptionData;
use Modules\Questions\Data\StudentQuestionData;
use Modules\Quizzes\Data\PaperQuestionData;

/**
 * The questions of an attempt as its student sees them. Costs no query once the questions are cached.
 */
final readonly class Paper
{
    public function __construct(private QuestionEngine $engine) {}

    /**
     * @param  int|null  $page  null for all pages
     * @return list<PaperQuestionData>
     */
    public function of(Sheet $sheet, ?int $page = null): array
    {
        $wanted = array_values(array_filter($sheet->questions, fn (SheetQuestion $question): bool => $page === null || $question->page === $page));
        $students = $this->engine->forStudents(array_values(array_unique(array_map(fn (SheetQuestion $question): int => $question->versionId, $wanted))));

        return array_map(fn (SheetQuestion $place): PaperQuestionData => new PaperQuestionData(
            position: $place->position,
            page: $place->page,
            maxMark: $place->maxMark,
            question: $this->inOrder($students[$place->versionId], $place->optionIds),
        ), $wanted);
    }

    /**
     * @param  list<string>  $optionIds
     */
    public function inOrder(StudentQuestionData $question, array $optionIds): StudentQuestionData
    {
        $byId = [];

        foreach ($question->options as $option) {
            $byId[$option->id] = $option;
        }

        return new StudentQuestionData(
            versionId: $question->versionId,
            kind: $question->kind,
            text: $question->text,
            options: array_map(fn (string $id): OptionData => $byId[$id], $optionIds),
            minWords: $question->minWords,
            maxWords: $question->maxWords,
            lines: $question->lines,
            template: $question->template,
        );
    }
}
