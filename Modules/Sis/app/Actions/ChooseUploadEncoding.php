<?php

declare(strict_types=1);

namespace Modules\Sis\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Core\Enums\TextEncoding;
use Modules\Sis\Enums\UploadStatus;
use Modules\Sis\Jobs\RunReadUpload;
use Modules\Sis\Models\Upload;

/**
 * Reads a file again after somebody said which letters look right.
 */
final readonly class ChooseUploadEncoding
{
    public function handle(int $uploadId, TextEncoding $encoding): void
    {
        DB::transaction(function () use ($uploadId, $encoding): void {
            $upload = Upload::query()->lockedAt($uploadId, UploadStatus::AwaitingEncoding);

            if ($upload instanceof Upload) {
                $upload->update(['status' => UploadStatus::Reading, 'encoding' => $encoding, 'samples' => null]);
                dispatch(new RunReadUpload($upload->id));
            }
        });
    }
}
