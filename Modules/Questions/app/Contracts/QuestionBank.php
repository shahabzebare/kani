<?php

declare(strict_types=1);

namespace Modules\Questions\Contracts;

use Modules\Questions\Data\BankCategoryData;
use Modules\Questions\Data\QuestionHistoryData;
use Modules\Questions\Data\UsableQuestionData;

/**
 * How a quiz finds its questions. Every course has one bank, and a quiz uses the bank of its own course.
 */
interface QuestionBank
{
    /**
     * Questions of other courses and unknown ids are left out of the result.
     *
     * @param  list<int>  $questionIds
     * @return array<int, UsableQuestionData> keyed by question id
     */
    public function questions(int $courseId, array $questionIds): array;

    /**
     * The categories in the order of the tree, each one above its children.
     *
     * @return list<BankCategoryData>
     */
    public function categories(int $courseId): array;

    /**
     * What a random question may be drawn from: ready questions only, never drafts or retired ones.
     *
     * @param  list<int>  $categoryIds
     * @return array<int, array<int, int>> category id => question id => version id, with an entry for every category
     */
    public function ready(array $categoryIds): array;

    /**
     * The versions that new attempts get. Questions without one are left out of the result.
     *
     * @param  list<int>  $questionIds
     * @return array<int, int> question id => version id
     */
    public function currentVersions(array $questionIds): array;

    /**
     * The questions that these versions belong to.
     *
     * @param  list<int>  $versionIds
     * @return array<int, QuestionHistoryData> keyed by question id
     */
    public function histories(array $versionIds): array;

    /**
     * Freezes versions that are now part of an attempt: from here on, a change makes a new version.
     *
     * @param  list<int>  $versionIds
     */
    public function markUsed(array $versionIds): void;
}
