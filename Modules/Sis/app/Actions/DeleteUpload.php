<?php

declare(strict_types=1);

namespace Modules\Sis\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Files\Contracts\FileLibrary;
use Modules\Sis\Enums\UploadStatus;
use Modules\Sis\Models\Upload;

/**
 * Forgets an upload with all its rows. Accounts that it made stay.
 */
final readonly class DeleteUpload
{
    public function __construct(private FileLibrary $files) {}

    public function handle(int $uploadId): void
    {
        DB::transaction(function () use ($uploadId): void {
            $steps = array_filter(UploadStatus::cases(), fn (UploadStatus $status): bool => ! $status->isWorking());
            $upload = Upload::query()->lockedAt($uploadId, ...array_values($steps));

            if ($upload instanceof Upload) {
                $this->files->delete(array_filter([$upload->file_id], is_string(...)));
                $upload->delete();
            }
        });
    }
}
