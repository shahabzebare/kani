<?php

declare(strict_types=1);

namespace Modules\Questions\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Questions\Enums\ImportStatus;
use Modules\Questions\Jobs\RunWriteImport;
use Modules\Questions\Models\ImportBatch;
use Modules\Questions\Models\ImportItem;

/**
 * The teacher's yes to an import. A second yes does nothing.
 */
final readonly class ConfirmImport
{
    public function handle(int $batchId, bool $asDrafts, int $userId): void
    {
        DB::transaction(function () use ($batchId, $asDrafts, $userId): void {
            $batch = ImportBatch::query()->lockedAt($batchId, ImportStatus::PreviewReady);

            if (! $batch instanceof ImportBatch) {
                return;
            }

            if (! ImportItem::query()->ofBatch($batch->id)->wanted()->exists()) {
                throw ValidationException::withMessages(['import' => __('questions.import.nothing_chosen')]);
            }

            $batch->update(['status' => ImportStatus::Committing, 'failure_code' => null]);
            dispatch(new RunWriteImport($batch->id, $asDrafts, $userId));
        });
    }
}
