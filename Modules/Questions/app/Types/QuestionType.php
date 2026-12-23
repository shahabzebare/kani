<?php

declare(strict_types=1);

namespace Modules\Questions\Types;

use Illuminate\Validation\ValidationException;
use Modules\Questions\Data\MarkedAnswerData;
use Modules\Questions\Data\StudentQuestionData;
use Modules\Questions\Enums\QuestionKind;

/**
 * Everything that differs between question types.
 *
 * Implementations read nothing but their arguments: no database, no clock, no current person.
 */
interface QuestionType
{
    public function kind(): QuestionKind;

    /**
     * Validation rules for "content" in the question form.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array;

    /**
     * Turns the validated form into what is stored in question_versions.content.
     *
     * @param  array<array-key, mixed>  $input
     * @return array<array-key, mixed>
     *
     * @throws ValidationException when the answers can't be marked, such as when none of them is right
     */
    public function content(array $input): array;

    /**
     * All HTML in the content, for its images and for search.
     *
     * @param  array<array-key, mixed>  $content
     * @return list<string>
     */
    public function texts(array $content): array;

    /**
     * @param  array<array-key, mixed>  $content
     */
    public function forStudents(int $versionId, string $text, array $content): StudentQuestionData;

    /**
     * @param  array<array-key, mixed>  $content
     * @return array{options: list<string>, texts: list<string>, graderInfo: string|null}
     */
    public function answerKey(array $content): array;

    /**
     * The answer as it is stored, null when it is empty, or false when it can't be an answer to this question.
     *
     * @param  list<string>  $optionIds
     * @param  array<array-key, mixed>  $answer
     * @return array<string, mixed>|false|null
     */
    public function clean(array $optionIds, array $answer): array|false|null;

    /**
     * @param  array<array-key, mixed>  $content
     * @param  array<string, mixed>  $answer  what clean() returned
     */
    public function mark(array $content, array $answer): MarkedAnswerData;
}
