<?php

declare(strict_types=1);

namespace Modules\Questions\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Questions\Enums\ImportStatus;
use Modules\Questions\Enums\TextEncoding;
use Modules\Questions\Jobs\RunReadImport;
use Modules\Questions\Models\ImportBatch;

/**
 * Reads a file again after a teacher said which letters look right.
 */
final readonly class ChooseImportEncoding
{
    public function handle(int $batchId, TextEncoding $encoding): void
    {
        DB::transaction(function () use ($batchId, $encoding): void {
            $batch = ImportBatch::query()->lockedAt($batchId, ImportStatus::AwaitingEncoding);

            if ($batch instanceof ImportBatch) {
                $batch->update(['status' => ImportStatus::Parsing, 'encoding' => $encoding, 'samples' => null]);
                dispatch(new RunReadImport($batch->id, app()->getLocale()));
            }
        });
    }
}
