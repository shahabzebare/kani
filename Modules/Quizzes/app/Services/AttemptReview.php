<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Modules\Questions\Contracts\QuestionEngine;
use Modules\Questions\Data\AnswerData;
use Modules\Questions\Data\AnswerKeyData;
use Modules\Questions\Data\OptionData;
use Modules\Questions\Enums\AnswerResult;
use Modules\Quizzes\Data\ReviewOptionsData;
use Modules\Quizzes\Data\ReviewQuestionData;
use Modules\Quizzes\Enums\Correction;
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
        private LoadMarkingRules $rules,
        private MarkAnswers $marking,
    ) {}

    /**
     * The questions look as their student saw them. The marks and the right answers follow what teachers corrected later.
     *
     * @param  list<AttemptQuestion>  $rows  of one quiz
     * @return list<ReviewQuestionData>
     */
    public function of(int $quizId, array $rows, ReviewOptionsData $options, bool $isGrader = false): array
    {
        $versionIds = array_values(array_unique(array_map(fn (AttemptQuestion $row): int => $row->question_version_id, $rows)));
        $questions = $this->engine->forStudents($versionIds);
        $rules = $this->rules->of($quizId);
        $keys = $options->feedback || $options->rightAnswer
            ? $this->engine->answerKeys(array_values(array_unique([...$versionIds, ...array_map($rules->gradedVersion(...), $versionIds)])))
            : [];
        $marked = $options->feedback || $options->correctness
            ? $this->marking->mark($rules, array_map(fn (AttemptQuestion $row): AnswerData => new AnswerData($row->question_version_id, $row->response), $rows))
            : [];
        $reviewed = [];

        foreach ($rows as $index => $row) {
            $question = $questions[$row->question_version_id];
            $correction = $rules->correction($row->question_version_id, $row->slot_id);
            // The question was not fair, so neither its key nor a verdict says anything to a student.
            $isOpen = $isGrader || ! in_array($correction, [Correction::FullMarks, Correction::NotCounted], true);
            $key = $keys === [] ? null : $this->key($keys, $rules, $row->question_version_id);

            $reviewed[] = new ReviewQuestionData(
                position: $row->position,
                question: $this->paper->inOrder($question, $row->presentation ?? array_map(fn (OptionData $option): string => $option->id, $question->options)),
                answer: $row->response,
                isFlagged: $row->flagged,
                maxMark: $options->marks && ($isGrader || $correction !== Correction::NotCounted) ? $row->max_mark : null,
                mark: $options->marks && $correction !== Correction::NotCounted ? $row->mark() : null,
                result: $options->correctness && (! $correction instanceof Correction || $correction->usesNewVersion()) ? $this->result($row, $marked[$index]->result) : null,
                feedback: $options->feedback && $isOpen ? $marked[$index]->feedback : [],
                generalFeedback: $options->feedback && $isOpen ? $key?->generalFeedback : null,
                comment: $options->feedback ? $row->manual_comment : null,
                key: $options->rightAnswer && $isOpen ? ($isGrader ? $key : $key?->forStudent()) : null,
                revision: $isGrader ? $row->grading_revision : null,
                isManual: $isGrader && $row->manual_mark !== null,
                correction: $options->marks || $options->correctness ? $correction : null,
            );
        }

        return $reviewed;
    }

    /**
     * With "either", the right answers of both versions.
     *
     * @param  array<int, AnswerKeyData>  $keys
     */
    private function key(array $keys, MarkingRules $rules, int $versionId): AnswerKeyData
    {
        $old = $keys[$versionId];
        $key = $keys[$rules->gradedVersion($versionId)];

        return ($rules->byVersion[$versionId] ?? null)?->correction !== Correction::Either ? $key : new AnswerKeyData(
            $key->versionId,
            $key->kind,
            $key->name,
            array_values(array_unique([...$key->correctOptions, ...$old->correctOptions])),
            array_values(array_unique([...$key->acceptedTexts, ...$old->acceptedTexts])),
            $key->generalFeedback,
            $key->graderInfo,
        );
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
