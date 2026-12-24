<?php

declare(strict_types=1);

namespace Modules\Quizzes\Exam;

use Illuminate\Validation\ValidationException;
use Modules\Questions\Contracts\QuestionEngine;
use Modules\Quizzes\Data\SaveData;

/**
 * Checks what a page sent. One answer that can't be right doesn't stop the others.
 */
final readonly class AnswerChanges
{
    public function __construct(private QuestionEngine $engine) {}

    /**
     * @return array{changes: list<int|string>, answers: array<int, array<string, mixed>|null>, refused: list<int>} changes as in ExamScripts
     */
    public function read(Sheet $sheet, SaveData $data): array
    {
        $changes = [];
        $answers = [];
        $refused = [];
        foreach ($data->answers as $position => $sent) {
            $question = $sheet->questions[$position] ?? null;

            try {
                $answer = $question instanceof SheetQuestion
                    ? $this->engine->clean($question->kind, $question->optionIds, $sent)
                    : throw ValidationException::withMessages([]);
                $changes[] = $position;
                $changes[] = $question->page;
                $changes[] = 'a';
                $changes[] = json_encode($answer, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                $answers[$position] = $answer;
            } catch (ValidationException) {
                $refused[] = $position;
            }
        }

        foreach (array_intersect_key($data->flags, $sheet->questions) as $position => $isFlagged) {
            $changes[] = $position;
            $changes[] = $sheet->questions[$position]->page;
            $changes[] = 'f';
            $changes[] = $isFlagged ? '1' : '0';
        }

        return ['changes' => $changes, 'answers' => $answers, 'refused' => $refused];
    }
}
