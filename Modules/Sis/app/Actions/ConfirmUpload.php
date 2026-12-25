<?php

declare(strict_types=1);

namespace Modules\Sis\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Sis\Data\UploadConfirmData;
use Modules\Sis\Enums\RowStatus;
use Modules\Sis\Enums\UploadStatus;
use Modules\Sis\Jobs\RunSaveUpload;
use Modules\Sis\Models\Upload;
use Modules\Sis\Models\UploadRow;

/**
 * Somebody has seen what the file would do and says yes. A second yes does nothing.
 */
final readonly class ConfirmUpload
{
    public function handle(int $uploadId, UploadConfirmData $form): void
    {
        DB::transaction(function () use ($uploadId, $form): void {
            $upload = Upload::query()->lockedAt($uploadId, UploadStatus::Ready);

            if (! $upload instanceof Upload) {
                return;
            }

            $counts = UploadRow::query()->of($uploadId)->countsByStatus();
            $wanted = ($counts[RowStatus::Create->value] ?? 0) + ($form->updates ? $counts[RowStatus::Update->value] ?? 0 : 0);

            if ($wanted === 0) {
                throw ValidationException::withMessages(['upload' => __('sis.upload.nothing_to_do')]);
            }

            if (isset($counts[RowStatus::Error->value]) && ! $form->leavesOutProblems) {
                throw ValidationException::withMessages(['leavesOutProblems' => __('sis.upload.problems_first')]);
            }

            $upload->update(['status' => UploadStatus::Saving, 'failure_code' => null]);
            dispatch(new RunSaveUpload($upload->id, $form->updates));
        });
    }
}
