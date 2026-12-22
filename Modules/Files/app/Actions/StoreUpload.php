<?php

declare(strict_types=1);

namespace Modules\Files\Actions;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Modules\Files\Data\FileData;
use Modules\Files\Enums\ScanStatus;
use Modules\Files\Models\File;
use Modules\Files\Models\FileBlob;
use Modules\Files\Services\CleanFileName;
use Modules\Files\Services\DescribeFile;
use RuntimeException;

/**
 * Stores an upload as a temporary file. Contents the site already has are not stored again.
 */
final readonly class StoreUpload
{
    public function __construct(
        private CleanFileName $names,
        private DescribeFile $describeFile,
    ) {}

    public function handle(UploadedFile $upload, int $userId): FileData
    {
        $sha256 = (string) hash_file('sha256', $upload->getPathname());

        // DeleteUnusedBlobs takes the same lock, so it can't remove contents that are being used again.
        $lock = Cache::lock("file-blob:{$sha256}", 120);
        $lock->block(60);

        try {
            return $this->describeFile->describe(File::query()->create([
                'blob_id' => ($this->existing($sha256) ?? $this->store($upload, $sha256))->id,
                'uploaded_by' => $userId,
                'expires_at' => now()->addHours(config()->integer('files.temporary_hours')),
                'name' => $this->names->clean($upload->getClientOriginalName()),
            ]));
        } finally {
            $lock->release();
        }
    }

    private function existing(string $sha256): ?FileBlob
    {
        return FileBlob::query()->whereSha256($sha256)->first();
    }

    private function store(UploadedFile $upload, string $sha256): FileBlob
    {
        $disk = config()->string('files.disk');
        $path = FileBlob::pathFor($sha256);

        throw_if(Storage::disk($disk)->putFileAs(dirname($path), $upload, basename($path)) === false, RuntimeException::class, "The upload could not be written to the {$disk} disk.");

        return FileBlob::query()->create([
            'sha256' => $sha256,
            'size_bytes' => $upload->getSize(),
            'mime_type' => $upload->getMimeType() ?? 'application/octet-stream',
            'disk' => $disk,
            'scan_status' => ScanStatus::Skipped,
        ]);
    }
}
