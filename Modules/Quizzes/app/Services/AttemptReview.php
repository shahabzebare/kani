<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Modules\Questions\Contracts\QuestionEngine;
use Modules\Questions\Data\AnswerData;
use Modules\Questions\Data\OptionData;
use Modules\Questions\Enums\AnswerResult;
use Modules\Quizzes\Data\ReviewOptionsData;
use Modules\Quizzes\Data\ReviewQuestionData;
use Modules\Quizzes\Enums\MarksShown;
use Modules\Quizzes\Exam\Paper;
use Modules\Quizzes\Models\AttemptQuestion;

/**
 * Questions with their answers, as far as somebody may see them.
 */
final readonly class AttemptReview
{
    public function __construct(
        private QuestionEngine $engine,
        private Paper $paper,
    ) {}

    /**
     * @param  list<AttemptQuestion>  $rows
     * @return list<ReviewQuestionData>
     */
    public function of(array $rows, ReviewOptionsData $options, bool $isGrader = false): array
    {
        if (! $options->attempt) {
            return [];
        }

        $versionIds = array_values(array_unique(array_map(fn (AttemptQuestion $row): int => $row->question_version_id, $rows)));
        $questions = $this->engine->forStudents($versionIds);
        $keys = $options->feedback || $options->rightAnswer ? $this->engine->answerKeys($versionIds) : [];
        $marked = $options->feedback || $options->correctness
            ? $this->engine->mark(array_map(fn (AttemptQuestion $row): AnswerData => new AnswerData($row->question_version_id, $row->response), $rows))
            : [];
        $showsMarks = $options->marks === MarksShown::Shown;
        $reviewed = [];

        foreach ($rows as $index => $row) {
            $question = $questions[$row->question_version_id];

            $reviewed[] = new ReviewQuestionData(
                position: $row->position,
                question: $this->paper->inOrder($question, $row->presentation ?? array_map(fn (OptionData $option): string => $option->id, $question->options)),
                answer: $row->response,
                isFlagged: $row->flagged,
                maxMark: $options->marks === MarksShown::Hidden ? null : $row->max_mark,
                mark: $showsMarks ? $row->mark() : null,
                result: $options->correctness ? $this->result($row, $marked[$index]->result) : null,
                feedback: $options->feedback ? $marked[$index]->feedback : [],
                generalFeedback: $options->feedback ? $keys[$row->question_version_id]->generalFeedback : null,
                comment: $options->feedback ? $row->manual_comment : null,
                key: $options->rightAnswer ? ($isGrader ? $keys[$row->question_version_id] : $keys[$row->question_version_id]->forStudent()) : null,
                revision: $isGrader ? $row->grading_revision : null,
                isManual: $isGrader && $row->manual_mark !== null,
            );
        }

        return $reviewed;
    }

    /**
     * A mark from a person decides whether an answer was right.
     */
    private function result(AttemptQuestion $row, AnswerResult $automatic): AnswerResult
    {
        return match (true) {
            $row->manual_mark === null => $automatic,
            $row->manual_mark >= $row->max_mark => AnswerResult::Correct,
            $row->manual_mark > 0 => AnswerResult::Partial,
            default => AnswerResult::Incorrect,
        };
    }
}
