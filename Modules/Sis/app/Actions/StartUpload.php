<?php

declare(strict_types=1);

namespace Modules\Sis\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Files\Contracts\FileLibrary;
use Modules\Sis\Data\UploadFormData;
use Modules\Sis\Enums\UploadStatus;
use Modules\Sis\Jobs\RunReadUpload;
use Modules\Sis\Models\Upload;
use Modules\Sis\Services\UploadUnit;

/**
 * Takes a file with people and has it read in the background. No account changes.
 */
final readonly class StartUpload
{
    public const int MOST_BYTES = 10 * 1024 * 1024;

    /** An upload that nobody finishes is deleted after this many days, because it holds names and phone numbers. */
    public const int KEEP_DAYS = 7;

    public function __construct(
        private FileLibrary $files,
        private UploadUnit $unit,
    ) {}

    public function handle(UploadFormData $form, int $userId): int
    {
        return DB::transaction(function () use ($form, $userId): int {
            $this->unit->check($form->unitId, $userId);

            // Nothing decides who may open files under this name, so nobody can download the list again.
            $file = $this->files->attach([$form->fileId], 'user_uploads', $userId)[$form->fileId];

            if ($file->sizeBytes > self::MOST_BYTES) {
                throw ValidationException::withMessages(['fileId' => __('sis.upload.too_big')]);
            }

            $upload = Upload::query()->create([
                'uploaded_by' => $userId,
                'file_id' => $file->id,
                'file_name' => $file->name,
                'default_unit_id' => $form->unitId,
                'status' => UploadStatus::Reading,
                'expires_at' => now()->addDays(self::KEEP_DAYS),
            ]);

            dispatch(new RunReadUpload($upload->id));

            return $upload->id;
        });
    }
}
