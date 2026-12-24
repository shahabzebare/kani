<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Illuminate\Support\Facades\DB;
use Modules\Questions\Contracts\QuestionEngine;
use Modules\Questions\Data\AnswerData;
use Modules\Quizzes\Models\AttemptQuestion;

/**
 * Gives answers the marks that need no person.
 */
final readonly class AutoMarks
{
    public function __construct(private QuestionEngine $engine) {}

    /**
     * @param  list<AttemptQuestion>  $questions  of one attempt
     */
    public function write(int $attemptId, array $questions): void
    {
        $marked = $this->engine->mark(array_map(
            fn (AttemptQuestion $question): AnswerData => new AnswerData($question->question_version_id, $question->response),
            $questions,
        ));
        $rows = [];

        foreach ($questions as $index => $question) {
            $fraction = $marked[$index]->fraction;
            $rows[] = [
                'position' => $question->position,
                'mark' => $fraction === null ? null : round($fraction * $question->max_mark, 5),
                // A person's mark stays, so there is nothing left to do.
                'waits' => $fraction === null && $question->manual_mark === null,
            ];
        }

        DB::update(<<<'SQL'
            UPDATE quiz_attempt_questions AS question
            SET auto_mark = marked.mark, needs_grading = marked.waits, updated_at = now()
            FROM jsonb_to_recordset(?::jsonb) AS marked (position smallint, mark numeric, waits boolean)
            WHERE question.attempt_id = ? AND question.position = marked.position
        SQL, [json_encode($rows, JSON_THROW_ON_ERROR), $attemptId]);
    }
}
