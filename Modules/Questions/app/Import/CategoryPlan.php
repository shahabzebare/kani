<?php

declare(strict_types=1);

namespace Modules\Questions\Import;

use Modules\Core\Contracts\RichText;
use Modules\Questions\Enums\ImportNote;
use Modules\Questions\Models\ImportBatch;
use Modules\Questions\Models\ImportCategory;
use Modules\Questions\Services\CategoryTree;
use Modules\Questions\Services\QuestionBanks;

/**
 * Plans where the questions of one file go: below the category the teacher chose, in the categories of the file.
 *
 * Only categories with questions are planned. Moodle also writes the empty ones above them.
 */
final class CategoryPlan
{
    private readonly CategoryTree $tree;

    /** @var array<string, array{id: int, existing: int|null}> by path */
    private array $planned = [];

    public function __construct(
        private readonly ImportBatch $batch,
        private readonly QuestionBanks $banks,
        private readonly RichText $richText,
        private readonly MoodleHtml $html,
        private readonly StagedImages $images,
    ) {
        $this->tree = CategoryTree::of($batch->bank_id);
    }

    /**
     * @return int|null null for the category the teacher chose
     */
    public function place(?SourceCategory $category, Notes $notes): ?int
    {
        if (! $category instanceof SourceCategory || ! $this->batch->use_categories) {
            return null;
        }

        $target = $this->batch->target_category_id;
        $room = CategoryTree::DEEPEST - ($target === null ? 0 : $this->tree->depth($target));
        $path = array_slice($category->path, 0, $room);

        if (count($path) < count($category->path)) {
            $notes->add(ImportNote::CategoryTooDeep, ['name' => array_last($category->path)]);
        }

        $key = '';
        $parent = ['id' => null, 'existing' => $target];

        foreach ($path as $index => $name) {
            $nameKey = $this->banks->key($name);
            $key .= '/'.str_replace('/', '//', $nameKey);
            $isLast = $index === count($category->path) - 1;
            $parent = $this->planned[$key] ??= $this->plan($key, $name, $nameKey, $parent, $isLast ? $category : null);
        }

        return $parent['id'];
    }

    /**
     * @param  array{id: int|null, existing: int|null}  $parent
     * @return array{id: int, existing: int|null}
     */
    private function plan(string $key, string $name, string $nameKey, array $parent, ?SourceCategory $details): array
    {
        $existing = $parent['existing'] === null ? null : $this->tree->childNamed($parent['existing'], $nameKey);
        $description = $details?->description;

        $planned = ImportCategory::query()->create([
            'batch_id' => $this->batch->id,
            'parent_id' => $parent['id'],
            'path_key' => $key,
            'name' => $name,
            'description' => $description instanceof SourceText ? $this->richText->clean($this->html->convert($description, $this->images, new Notes)) ?? '' : '',
            'idnumber' => mb_strlen($details->idNumber ?? '') > 100 ? null : $details?->idNumber,
            'existing_category_id' => $existing,
        ]);

        return ['id' => $planned->id, 'existing' => $existing];
    }
}
