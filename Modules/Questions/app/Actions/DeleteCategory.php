<?php

declare(strict_types=1);

namespace Modules\Questions\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Questions\Models\Bank;
use Modules\Questions\Models\Category;
use Modules\Questions\Models\Question;
use Modules\Questions\Services\CategoryTree;
use Modules\Questions\Services\QuestionUses;

/**
 * Deletes an empty category, or moves its questions to another one first.
 */
final readonly class DeleteCategory
{
    public function __construct(private QuestionUses $uses) {}

    public function handle(Category $category, ?int $moveTo): void
    {
        DB::transaction(function () use ($category, $moveTo): void {
            Bank::query()->whereKey($category->bank_id)->lockForUpdate()->firstOrFail();
            $tree = CategoryTree::of($category->bank_id);

            $problem = match (true) {
                $tree->size() === 1 => 'questions.category_last',
                $tree->idsUnder($category->id) !== [$category->id] => 'questions.category_has_children',
                $this->uses->drawsFrom($category->id) => 'questions.category_in_use',
                $moveTo !== null && ($moveTo === $category->id || ! $tree->has($moveTo)) => 'questions.category_gone',
                $moveTo === null && Question::query()->where('category_id', $category->id)->exists() => 'questions.category_not_empty',
                default => null,
            };

            if ($problem !== null) {
                throw ValidationException::withMessages(['category' => __($problem)]);
            }

            Question::query()->where('category_id', $category->id)->update(['category_id' => $moveTo]);
            Category::query()->whereKey($category->id)->delete();
        });
    }
}
