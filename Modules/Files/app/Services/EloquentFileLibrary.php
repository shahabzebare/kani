<?php

declare(strict_types=1);

namespace Modules\Files\Services;

use Illuminate\Support\Facades\Storage;
use Modules\Files\Actions\AttachUploads;
use Modules\Files\Actions\DuplicateFiles;
use Modules\Files\Contracts\FileLibrary;
use Modules\Files\Enums\ScanStatus;
use Modules\Files\Models\File;
use Modules\Files\Models\FileBlob;

final readonly class EloquentFileLibrary implements FileLibrary
{
    public function __construct(
        private AttachUploads $attachUploads,
        private DuplicateFiles $duplicateFiles,
        private DescribeFile $describeFile,
    ) {}

    public function attach(array $ids, string $linkedAs, int $userId): array
    {
        $this->attachUploads->handle($ids, $linkedAs, $userId);

        return $this->findMany($ids);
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
