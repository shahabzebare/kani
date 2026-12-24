<?php

declare(strict_types=1);

namespace Modules\Questions\Contracts;

use Modules\Questions\Data\QuestionUseData;

/**
 * Something that gives questions to students, such as quizzes.
 *
 * Tag the implementation with this interface's name in the module's service provider. The bank asks it before a
 * question is deleted or an image of a question is opened.
 */
interface UsesQuestions
{
    /**
     * @param  list<int>  $questionIds
     * @return array<int, list<QuestionUseData>> keyed by question id; questions without uses may be left out
     */
    public function uses(array $questionIds): array;

    /**
     * Whether random questions are drawn from this category.
     */
    public function drawsFrom(int $categoryId): bool;

    /**
     * Whether this person meets one of these versions as a student.
     *
     * @param  list<int>  $versionIds
     */
    public function shows(array $versionIds, int $userId): bool;
}
