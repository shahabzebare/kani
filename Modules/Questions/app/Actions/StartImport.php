<?php

declare(strict_types=1);

namespace Modules\Questions\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Files\Contracts\FileLibrary;
use Modules\Questions\Data\ImportFormData;
use Modules\Questions\Enums\ImportStatus;
use Modules\Questions\Jobs\RunReadImport;
use Modules\Questions\Models\Category;
use Modules\Questions\Models\ImportBatch;

/**
 * Takes an uploaded question file and has it read in the background.
 */
final readonly class StartImport
{
    public const int MOST_BYTES = 50 * 1024 * 1024;

    /** An import nobody finishes is deleted after this many days. */
    public const int KEEP_DAYS = 7;

    public function __construct(private FileLibrary $files) {}

    public function handle(int $bankId, ImportFormData $form, int $userId): int
    {
        return DB::transaction(function () use ($bankId, $form, $userId): int {
            if (! Category::query()->inBank($bankId)->whereKey($form->categoryId)->exists()) {
                throw ValidationException::withMessages(['categoryId' => __('questions.category_gone')]);
            }

            // Nothing decides who may open files under this name, so nobody can download the exam questions again.
            $file = $this->files->attach([$form->fileId], 'question_import_batches', $userId)[$form->fileId];

            if ($file->sizeBytes > self::MOST_BYTES) {
                throw ValidationException::withMessages(['fileId' => __('questions.import.failure.too_big', ['detail' => '50 MB'])]);
            }

            $batch = ImportBatch::query()->create([
                'bank_id' => $bankId,
                'target_category_id' => $form->categoryId,
                'uploaded_by' => $userId,
                'file_id' => $file->id,
                'file_name' => $file->name,
                'status' => ImportStatus::Parsing,
                'use_categories' => $form->useCategories,
                'expires_at' => now()->addDays(self::KEEP_DAYS),
            ]);

            dispatch(new RunReadImport($batch->id, app()->getLocale()));

            return $batch->id;
        });
    }
}
