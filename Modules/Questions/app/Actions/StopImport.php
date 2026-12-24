<?php

declare(strict_types=1);

namespace Modules\Questions\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Questions\Enums\ImportFailure;
use Modules\Questions\Enums\ImportStatus;
use Modules\Questions\Models\ImportBatch;
use Modules\Questions\Services\ImportContents;

/**
 * Ends a step that can't go on. A file that can't be read is thrown away. When writing failed, nothing was written, and
 * the teacher can try again.
 */
final readonly class StopImport
{
    public function __construct(private ImportContents $contents) {}

    public function handle(int $batchId, ImportFailure $failure, ?string $detail = null): void
    {
        DB::transaction(function () use ($batchId, $failure, $detail): void {
            $isWriting = $failure === ImportFailure::NotWritten;
            $batch = ImportBatch::query()->lockedAt($batchId, $isWriting ? ImportStatus::Committing : ImportStatus::Parsing);

            if (! $batch instanceof ImportBatch) {
                return;
            }

            if (! $isWriting) {
                $this->contents->delete($batch);
            }

            $batch->update([
                'status' => $isWriting ? ImportStatus::PreviewReady : ImportStatus::Failed,
                'failure_code' => $failure,
                'failure_detail' => $detail,
            ]);
        });
    }
}
