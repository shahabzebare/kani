<?php

declare(strict_types=1);

namespace Modules\Questions\Services;

use Modules\Questions\Data\AnswerKeyData;
use Modules\Questions\Data\ImportCategoryData;
use Modules\Questions\Data\ImportItemData;
use Modules\Questions\Enums\ImportItemStatus;
use Modules\Questions\Models\ImportBatch;
use Modules\Questions\Models\ImportCategory;
use Modules\Questions\Models\ImportItem;
use Modules\Questions\Queries\ImportItemQuery;

/**
 * What a teacher sees of a file before and after its questions go into the bank.
 */
final readonly class ImportPreview
{
    public const int PER_PAGE = 50;

    public function __construct(private QuestionTypes $types) {}

    /**
     * @return array{rows: list<ImportItemData>, total: int}
     */
    public function page(ImportBatch $batch, ?ImportItemStatus $status, int $page): array
    {
        $query = ImportItem::query()->ofBatch($batch->id)
            ->when($status instanceof ImportItemStatus, fn (ImportItemQuery $items): ImportItemQuery => $items->where('status', $status));
        $total = $query->toBase()->getCountForPagination();
        $names = ImportCategory::query()->ofBatch($batch->id)->pluck('name', 'id');

        return ['total' => $total, 'rows' => array_values(array_map(function (ImportItem $item) use ($names): ImportItemData {
            $name = $names->get($item->import_category_id ?? 0);

            return new ImportItemData(
                id: $item->id,
                position: $item->position,
                line: $item->line,
                sourceType: $item->source_type,
                kind: $item->type,
                name: $item->name,
                category: is_string($name) ? $name : null,
                status: $item->status,
                isWanted: $item->is_wanted,
                notes: $item->notes,
                question: $item->payload === null || $item->type === null ? null : $this->types->of($item->type)->forStudents(0, $item->payload['text'], $item->payload['content']),
                answerKey: $this->answerKey($item),
                duplicateOf: $item->duplicate_of_question_id,
                questionId: $item->created_question_id,
            );
        }, $query->orderBy('position')->forPage($page, self::PER_PAGE)->get()->all()))];
    }

    /**
     * @return list<ImportCategoryData> each category above those inside it
     */
    public function categories(ImportBatch $batch): array
    {
        $counts = ImportItem::query()->ofBatch($batch->id)->wanted()->whereNotNull('import_category_id')
            ->selectRaw('import_category_id, count(*) AS questions')->groupBy('import_category_id')
            ->toBase()->pluck('questions', 'import_category_id');
        $children = [];

        foreach (ImportCategory::query()->ofBatch($batch->id)->orderBy('id')->get() as $category) {
            $count = $counts->get($category->id);
            $children[$category->parent_id ?? 0][] = new ImportCategoryData(
                id: $category->id,
                name: $category->name,
                depth: mb_substr_count(str_replace('//', '', $category->path_key), '/'),
                questions: is_int($count) ? $count : 0,
                categoryId: $category->existing_category_id,
            );
        }

        return $this->inOrder($children, 0);
    }

    /**
     * @param  array<int, list<ImportCategoryData>>  $children
     * @return list<ImportCategoryData>
     */
    private function inOrder(array $children, int $parentId): array
    {
        $ordered = [];

        foreach ($children[$parentId] ?? [] as $category) {
            $ordered = [...$ordered, $category, ...$this->inOrder($children, $category->id)];
        }

        return $ordered;
    }

    private function answerKey(ImportItem $item): ?AnswerKeyData
    {
        if ($item->payload === null || $item->type === null) {
            return null;
        }

        $key = $this->types->of($item->type)->answerKey($item->payload['content']);

        return new AnswerKeyData(
            versionId: 0,
            kind: $item->type,
            name: $item->name,
            correctOptions: $key['options'],
            acceptedTexts: $key['texts'],
            generalFeedback: $item->payload['general_feedback'] === '' ? null : $item->payload['general_feedback'],
            graderInfo: $key['graderInfo'],
        );
    }
}
