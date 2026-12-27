<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Illuminate\Support\Facades\DB;
use Modules\Questions\Data\AnswerData;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\AttemptQuestion;

/**
 * Gives answers the marks that need no person.
 */
final readonly class AutoMarks
{
    public function __construct(
        private LoadMarkingRules $rules,
        private MarkAnswers $answers,
    ) {}

    /**
     * @param  list<AttemptQuestion>  $questions  of this attempt
     */
    public function write(Attempt $attempt, array $questions): void
    {
        $marked = $this->answers->mark($this->rules->of($attempt->quiz_id), array_map(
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
            SET auto_mark = CASE WHEN slot.is_counted THEN marked.mark ELSE coalesce(marked.mark, 0) END,
                needs_grading = marked.waits AND slot.is_counted, updated_at = now()
            FROM jsonb_to_recordset(?::jsonb) AS marked (position smallint, mark numeric, waits boolean), quiz_slots AS slot
            WHERE question.attempt_id = ? AND question.position = marked.position AND slot.id = question.slot_id
        SQL, [json_encode($rows, JSON_THROW_ON_ERROR), $attempt->id]);
    }
}
