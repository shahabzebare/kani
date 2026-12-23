<?php

declare(strict_types=1);

namespace Modules\Questions\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Questions\Data\CategoryFormData;
use Modules\Questions\Models\Bank;
use Modules\Questions\Models\Category;
use Modules\Questions\Services\CategoryTree;
use Modules\Questions\Services\QuestionBanks;

/**
 * Adds a category, or renames and moves one with everything below it.
 */
final readonly class SaveCategory
{
    public function __construct(private QuestionBanks $banks) {}

    public function handle(int $bankId, CategoryFormData $form, ?int $categoryId = null): int
    {
        return DB::transaction(function () use ($bankId, $form, $categoryId): int {
            // One change to a tree at a time, so two moves can't put a category below itself.
            Bank::query()->whereKey($bankId)->lockForUpdate()->firstOrFail();
            $tree = CategoryTree::of($bankId);

            $depth = $this->depthBelow($tree, $form->parentId);
            $height = $categoryId === null ? 1 : $tree->height($categoryId);

            if ($categoryId !== null && $form->parentId !== null && in_array($form->parentId, $tree->idsUnder($categoryId), true)) {
                throw ValidationException::withMessages(['parentId' => __('questions.category_in_itself')]);
            }

            if ($depth + $height - 1 > CategoryTree::DEEPEST) {
                throw ValidationException::withMessages(['parentId' => __('questions.category_too_deep', ['count' => (string) CategoryTree::DEEPEST])]);
            }

            $key = $this->banks->key($form->name);

            if ($key === '' || $tree->hasSibling($form->parentId, $key, $categoryId)) {
                throw ValidationException::withMessages(['name' => __('questions.category_name_taken')]);
            }

            $values = ['name' => mb_trim($form->name), 'name_key' => $key, 'parent_id' => $form->parentId, 'depth' => $depth];

            if ($categoryId === null) {
                return Category::query()->create([...$values, 'bank_id' => $bankId, 'position' => $tree->size()])->id;
            }

            $shift = $depth - $tree->depth($categoryId);
            Category::query()->whereKey(array_diff($tree->idsUnder($categoryId), [$categoryId]))->increment('depth', $shift);
            Category::query()->whereKey($categoryId)->update($values);

            return $categoryId;
        });
    }

    private function depthBelow(CategoryTree $tree, ?int $parentId): int
    {
        if ($parentId === null) {
            return 1;
        }

        return $tree->has($parentId)
            ? $tree->depth($parentId) + 1
            : throw ValidationException::withMessages(['parentId' => __('questions.category_gone')]);
    }
}
