<?php

declare(strict_types=1);

namespace Modules\Questions\Contracts;

use Illuminate\Validation\ValidationException;
use Modules\Questions\Data\AnswerData;
use Modules\Questions\Data\AnswerKeyData;
use Modules\Questions\Data\MarkedAnswerData;
use Modules\Questions\Data\StudentQuestionData;
use Modules\Questions\Enums\QuestionKind;

/**
 * Shows questions, checks what comes back and marks it.
 */
interface QuestionEngine
{
    /**
     * Safe to send to students. Cached, so a full exam hall costs one query.
     *
     * @param  list<int>  $versionIds
     * @return array<int, StudentQuestionData> keyed by version id
     */
    public function forStudents(array $versionIds): array;

    /**
     * The right answers. Never send this to someone who is still answering.
     *
     * @param  list<int>  $versionIds
     * @return array<int, AnswerKeyData> keyed by version id
     */
    public function answerKeys(array $versionIds): array;

    /**
     * Turns what a browser sent into an answer that can be stored. It reads nothing, so it is fast enough for autosave.
     *
     * @param  list<string>  $optionIds  the options of the question
     * @return array<string, mixed>|null null when the student took the answer back
     *
     * @throws ValidationException when it can't be an answer to such a question
     */
    public function clean(QuestionKind $kind, array $optionIds, mixed $answer): ?array;

    /**
     * Marks any number of answers with one query.
     *
     * @template TKey of array-key
     *
     * @param  array<TKey, AnswerData>  $answers
     * @return array<TKey, MarkedAnswerData>
     */
    public function mark(array $answers): array;
}
