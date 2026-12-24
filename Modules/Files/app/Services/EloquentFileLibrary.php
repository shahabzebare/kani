<?php

declare(strict_types=1);

namespace Modules\Files\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Files\Actions\AttachUploads;
use Modules\Files\Actions\DuplicateFiles;
use Modules\Files\Actions\StoreUpload;
use Modules\Files\Contracts\FileLibrary;
use Modules\Files\Data\FileData;
use Modules\Files\Enums\ScanStatus;
use Modules\Files\Models\File;
use Modules\Files\Models\FileBlob;

final readonly class EloquentFileLibrary implements FileLibrary
{
    public function __construct(
        private AttachUploads $attachUploads,
        private DuplicateFiles $duplicateFiles,
        private StoreUpload $storeUpload,
        private DescribeFile $describeFile,
    ) {}

    public function attach(array $ids, string $linkedAs, int $userId): array
    {
        $this->attachUploads->handle($ids, $linkedAs, $userId);

        return $this->findMany($ids);
    }

    public function add(string $path, string $name, string $linkedAs, int $userId): FileData
    {
        $file = $this->storeUpload->handle(new UploadedFile($path, $name, test: true), $userId);
        $this->attachUploads->handle([$file->id], $linkedAs, $userId);

        return $file;
    }

    public function copyTo(string $id, string $path): void
    {
        $blob = File::query()->with('blob')->findOrFail($id)->blob;

        file_put_contents($path, Storage::disk($blob->disk)->readStream(FileBlob::pathFor($blob->sha256)));
    }

    public function hashes(array $ids): array
    {
        $hashes = [];

        if ($ids !== []) {
            foreach (File::query()->whereKey($ids)->with('blob')->get() as $file) {
                $hashes[$file->id] = $file->blob->sha256;
            }
        }

        return $hashes;
    }

    public function findMany(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $files = File::query()->whereKey($ids)->with('blob')->get()->keyBy('id');
        $found = [];

        foreach ($ids as $id) {
            $file = $files->get($id);

            if ($file instanceof File) {
                $found[$id] = $this->describeFile->describe($file);
            }
        }

        return $found;
    }

    public function duplicate(array $ids, int $userId): array
    {
        return $ids === [] ? [] : $this->duplicateFiles->handle($ids, $userId);
    }

    public function delete(array $ids): void
    {
        if ($ids !== []) {
            File::query()->whereKey($ids)->delete();
        }
    }

    public function streams(array $ids): iterable
    {
        foreach (array_chunk($ids, 200) as $chunk) {
            $files = File::query()->whereKey($chunk)->with('blob')->get()->keyBy('id');

            foreach ($chunk as $id) {
                $blob = $files->get($id)?->blob;
                $stream = $blob instanceof FileBlob && $blob->scan_status !== ScanStatus::Infected
                    ? Storage::disk($blob->disk)->readStream(FileBlob::pathFor($blob->sha256))
                    : null;

                if ($stream !== null) {
                    yield $id => $stream;
                }
            }
        }
    }

    public function maxBytes(): int
    {
        return config()->integer('files.max_bytes');
    }
}
