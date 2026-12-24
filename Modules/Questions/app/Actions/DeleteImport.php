<?php

declare(strict_types=1);

namespace Modules\Questions\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Questions\Enums\ImportStatus;
use Modules\Questions\Models\ImportBatch;
use Modules\Questions\Services\ImportContents;

/**
 * Forgets an import. Questions that are in the bank already stay there.
 */
final readonly class DeleteImport
{
    public function __construct(private ImportContents $contents) {}

    public function handle(int $batchId): void
    {
        DB::transaction(function () use ($batchId): void {
            $batch = ImportBatch::query()->whereKey($batchId)
                ->whereNotIn('status', [ImportStatus::Parsing, ImportStatus::Committing])
                ->lockForUpdate()->first();

            if ($batch instanceof ImportBatch) {
                $this->contents->delete($batch);
                $batch->delete();
            }
        });
    }
}
