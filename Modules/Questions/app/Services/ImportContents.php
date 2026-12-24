<?php

declare(strict_types=1);

namespace Modules\Questions\Services;

use Modules\Files\Contracts\FileLibrary;
use Modules\Questions\Models\ImportBatch;
use Modules\Questions\Models\ImportCategory;
use Modules\Questions\Models\ImportFile;
use Modules\Questions\Models\ImportItem;

/**
 * What an import keeps besides its own row.
 */
final readonly class ImportContents
{
    public function __construct(
        private FileLibrary $files,
        private QuestionFiles $questionFiles,
    ) {}

    public function delete(ImportBatch $batch): void
    {
        ImportItem::query()->ofBatch($batch->id)->delete();
        ImportCategory::query()->ofBatch($batch->id)->delete();
        $this->deleteStagedImages($batch);

        if ($batch->file_id !== null) {
            $this->files->delete([$batch->file_id]);
        }
    }

    /**
     * Images that a question of the bank shows by now stay.
     */
    public function deleteStagedImages(ImportBatch $batch): void
    {
        $staged = ImportFile::query()->where('batch_id', $batch->id);
        $fileIds = $staged->fileIds();
        $staged->delete();

        foreach (array_chunk($fileIds, 1000) as $chunk) {
            $this->questionFiles->deleteUnused($chunk);
        }
    }
}
