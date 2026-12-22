<?php

declare(strict_types=1);

namespace Modules\Files\Actions;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Modules\Files\Models\FileBlob;

/**
 * Frees the storage of contents that no file has used for a day.
 */
final readonly class DeleteUnusedBlobs
{
    public function handle(): void
    {
        FileBlob::query()
            ->unused()
            ->where('created_at', '<', now()->subDay())
            ->eachById(function (FileBlob $blob): void {
                Cache::lock("file-blob:{$blob->sha256}", 120)->block(60, function () use ($blob): void {
                    // Someone may have uploaded the same contents since the list was read.
                    if (FileBlob::query()->unused()->whereKey($blob->id)->delete() === 1) {
                        Storage::disk($blob->disk)->delete(FileBlob::pathFor($blob->sha256));
                    }
                });
            });
    }
}
