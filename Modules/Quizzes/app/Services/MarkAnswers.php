<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Modules\Questions\Contracts\QuestionEngine;
use Modules\Questions\Data\AnswerData;
use Modules\Questions\Data\MarkedAnswerData;
use Modules\Questions\Enums\AnswerResult;
use Modules\Quizzes\Enums\Correction;

/**
 * Marks answers as the question bank does, and then as teachers have corrected it for this quiz.
 */
final readonly class MarkAnswers
{
    public function __construct(private QuestionEngine $engine) {}

    /**
     * @template TKey of array-key
     *
     * @param  array<TKey, AnswerData>  $answers  with the versions that the students saw
     * @return array<TKey, MarkedAnswerData>
     */
    public function mark(MarkingRules $rules, array $answers): array
    {
        $marked = $this->engine->mark(array_map(
            fn (AnswerData $answer): AnswerData => new AnswerData($rules->gradedVersion($answer->versionId), $answer->answer),
            $answers,
        ));
        $either = array_filter($answers, fn (AnswerData $answer): bool => ($rules->byVersion[$answer->versionId] ?? null)?->correction === Correction::Either);

        foreach ($either === [] ? [] : $this->engine->mark($either) as $key => $original) {
            if ($original->fraction > $marked[$key]->fraction) {
                $marked[$key] = $original;
            }
        }

        foreach ($answers as $key => $answer) {
            if (($rules->byVersion[$answer->versionId] ?? null)?->correction === Correction::FullMarks) {
                $marked[$key] = new MarkedAnswerData(AnswerResult::Correct, 1.0);
            }
        }

        return $marked;
    }
}
