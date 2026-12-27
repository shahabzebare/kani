<?php

declare(strict_types=1);

namespace Modules\Questions\Services;

use Modules\Questions\Contracts\QuestionBank;
use Modules\Questions\Data\BankCategoryData;
use Modules\Questions\Data\QuestionHistoryData;
use Modules\Questions\Data\UsableQuestionData;
use Modules\Questions\Models\Category;
use Modules\Questions\Models\Question;
use Modules\Questions\Models\Version;

final readonly class EloquentQuestionBank implements QuestionBank
{
    public function __construct(private QuestionBanks $banks) {}

    public function questions(int $courseId, array $questionIds): array
    {
        $found = [];

        foreach (Question::query()->ofCourse($courseId)->whereKey($questionIds)->with(['latest', 'usable'])->get() as $question) {
            $shown = $question->usable ?? $question->latest;

            $found[$question->id] = new UsableQuestionData(
                id: $question->id,
                categoryId: $question->category_id,
                kind: $question->type,
                name: $shown->name,
                defaultMark: $shown->default_mark,
                versionId: $question->usable_version_id,
            );
        }

        return $found;
    }

    public function categories(int $courseId): array
    {
        return array_map(fn (Category $category): BankCategoryData => new BankCategoryData(
            id: $category->id,
            parentId: $category->parent_id,
            name: $category->name,
            depth: $category->depth,
            questions: $category->questions_count ?? 0,
            ready: $category->ready_count ?? 0,
        ), CategoryTree::of($this->banks->of($courseId)->id)->inOrder());
    }

    public function ready(array $categoryIds): array
    {
        $found = array_fill_keys($categoryIds, []);

        foreach (Question::query()->usable()->whereIn('category_id', $categoryIds)->orderBy('id')->get(['id', 'category_id', 'usable_version_id']) as $question) {
            $found[$question->category_id][$question->id] = (int) $question->usable_version_id;
        }

        return $found;
    }

    public function currentVersions(array $questionIds): array
    {
        $found = [];

        foreach (Question::query()->whereKey($questionIds)->whereNotNull('usable_version_id')->get(['id', 'usable_version_id']) as $question) {
            $found[$question->id] = (int) $question->usable_version_id;
        }

        return $found;
    }

    public function histories(array $versionIds): array
    {
        $found = [];
        $questions = Question::query()
            ->whereIn('id', Version::query()->whereKey($versionIds)->select('question_id'))
            ->with(['latest:id,name', 'usable:id,name', 'versions:id,question_id,version'])
            ->get();

        foreach ($questions as $question) {
            $found[$question->id] = new QuestionHistoryData(
                id: $question->id,
                kind: $question->type,
                name: ($question->usable ?? $question->latest)->name,
                versions: $question->versions->mapWithKeys(fn (Version $version): array => [$version->id => $version->version])->all(),
                currentVersionId: $question->usable_version_id,
                editUrl: route('questions.edit', $question->id, false),
            );
        }

        return $found;
    }

    public function markUsed(array $versionIds): void
    {
        Version::query()->whereKey($versionIds)->whereNull('first_used_at')->toBase()->update(['first_used_at' => now()]);
    }
}
