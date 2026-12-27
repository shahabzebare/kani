<?php

declare(strict_types=1);

namespace Modules\Sis\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Files\Contracts\FileLibrary;
use Modules\Sis\Enums\UploadFailure;
use Modules\Sis\Enums\UploadStatus;
use Modules\Sis\Models\Upload;
use Modules\Sis\Models\UploadRow;

/**
 * Ends a step that can't go on. A file that can't be read is thrown away. When saving stopped halfway, the accounts that
 * are saved stay, and somebody can go on with the rest.
 */
final readonly class StopUpload
{
    public function __construct(private FileLibrary $files) {}

    public function handle(int $uploadId, UploadFailure $failure, ?string $detail = null): void
    {
        DB::transaction(function () use ($uploadId, $failure, $detail): void {
            $isSaving = $failure === UploadFailure::NotFinished;
            $upload = Upload::query()->lockedAt($uploadId, $isSaving ? UploadStatus::Saving : UploadStatus::Reading);

            if (! $upload instanceof Upload) {
                return;
            }

            if (! $isSaving) {
                UploadRow::query()->of($upload->id)->delete();
                $this->files->delete(array_filter([$upload->file_id], is_string(...)));
            }

            $upload->update([
                'status' => $isSaving ? UploadStatus::Ready : UploadStatus::Failed,
                'failure_code' => $failure,
                'failure_detail' => $detail,
            ]);
        });
    }
}
