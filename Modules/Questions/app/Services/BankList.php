<?php

declare(strict_types=1);

namespace Modules\Questions\Services;

use Modules\Questions\Data\BankFilterData;
use Modules\Questions\Data\QuestionRowData;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Models\Question;
use Modules\Questions\Models\Tag;
use Modules\Questions\Queries\QuestionQuery;

/**
 * One page of a question bank, the last changed first. The number of queries doesn't depend on the number of questions.
 */
final readonly class BankList
{
    public const int PER_PAGE = 50;

    public function __construct(
        private AnswerText $text,
        private QuestionUses $uses,
    ) {}

    /**
     * @return array{rows: list<QuestionRowData>, total: int}
     */
    public function page(int $bankId, BankFilterData $filter): array
    {
        $search = $this->text->forSearch($filter->search ?? '');

        $query = Question::query()
            ->where('questions.bank_id', $bankId)
            ->when($filter->category !== null, fn (QuestionQuery $query): QuestionQuery => $query->whereIn('category_id', $this->categories($bankId, (int) $filter->category)))
            ->when($filter->kind instanceof QuestionKind, fn (QuestionQuery $query): QuestionQuery => $query->where('type', $filter->kind))
            ->inStatus($filter->status)
            ->when($search !== '', fn (QuestionQuery $query): QuestionQuery => $query->matching($search));

        $total = $query->toBase()->getCountForPagination();
        $questions = $query->with(['latest', 'tags'])->orderByDesc('updated_at')->orderByDesc('id')->forPage($filter->page, self::PER_PAGE)->get();
        $uses = $this->uses->of(array_values(array_map(fn (Question $question): int => $question->id, $questions->all())));

        return ['total' => $total, 'rows' => array_values(array_map(fn (Question $question): QuestionRowData => new QuestionRowData(
            id: $question->id,
            categoryId: $question->category_id,
            kind: $question->type,
            name: $question->latest->name,
            status: $question->latest->status,
            source: $question->latest->source,
            version: $question->latest->version,
            mark: $question->latest->default_mark,
            tags: array_values(array_map(fn (Tag $tag): string => $tag->name, $question->tags->all())),
            uses: count($uses[$question->id]),
            isUsable: $question->usable_version_id !== null && ! $question->is_hidden,
            updatedAt: $question->updated_at,
        ), $questions->all()))];
    }

    /**
     * @return list<int>
     */
    private function categories(int $bankId, int $categoryId): array
    {
        $tree = CategoryTree::of($bankId);

        return $tree->has($categoryId) ? $tree->idsUnder($categoryId) : [];
    }
}
