<?php

declare(strict_types=1);

namespace Modules\Questions\Actions;

use Illuminate\Validation\ValidationException;
use Modules\Questions\Enums\ImportStatus;
use Modules\Questions\Models\Category;
use Modules\Questions\Models\ImportBatch;
use Modules\Questions\Models\ImportCategory;

/**
 * Sends the questions of one category in the file to a category of the bank.
 */
final readonly class MapImportCategory
{
    /**
     * @param  int|null  $categoryId  null makes a new category with the name from the file
     */
    public function handle(ImportBatch $batch, int $importCategoryId, ?int $categoryId): void
    {
        if ($batch->status !== ImportStatus::PreviewReady) {
            return;
        }

        if ($categoryId !== null && ! Category::query()->inBank($batch->bank_id)->whereKey($categoryId)->exists()) {
            throw ValidationException::withMessages(['categoryId' => __('questions.category_gone')]);
        }

        ImportCategory::query()->ofBatch($batch->id)->whereKey($importCategoryId)->update(['existing_category_id' => $categoryId]);
    }
}
