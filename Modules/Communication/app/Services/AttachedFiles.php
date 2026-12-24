<?php

declare(strict_types=1);

namespace Modules\Communication\Services;

use Illuminate\Support\Number;
use Illuminate\Validation\ValidationException;
use Modules\Files\Contracts\FileLibrary;
use Modules\Files\Data\FileData;

/**
 * What the files on announcements and on posts have in common.
 */
final readonly class AttachedFiles
{
    public function __construct(private FileLibrary $files) {}

    /**
     * Keeps the new files among $fileIds and deletes those of $current that are no longer listed.
     *
     * @param  list<string>  $fileIds
     * @param  list<string>  $current
     * @return list<string> the files there are now, in order
     *
     * @throws ValidationException
     */
    public function replace(array $fileIds, array $current, string $table, int $userId): array
    {
        $fileIds = array_values(array_unique($fileIds));
        $maxFiles = config()->integer('communication.max_files');

        throw_if(count($fileIds) > $maxFiles, ValidationException::withMessages([
            'fileIds' => __('communication.files.too_many', ['max' => (string) $maxFiles]),
        ]));

        foreach ($this->files->attach(array_values(array_diff($fileIds, $current)), $table, $userId) as $file) {
            throw_if($file->sizeBytes > $this->maxBytes(), ValidationException::withMessages([
                'fileIds' => __('communication.files.too_big', ['name' => $file->name, 'max' => (string) Number::fileSize($this->maxBytes())]),
            ]));
        }

        $this->files->delete(array_values(array_diff($current, $fileIds)));

        return $fileIds;
    }

    /**
     * @param  array<int, list<string>>  $fileIds  keyed by what the files belong to
     * @return array<int, list<FileData>> with the same keys
     */
    public function describe(array $fileIds): array
    {
        $files = $this->files->findMany(array_merge(...array_values($fileIds)));

        return array_map(fn (array $ids): array => array_values(array_intersect_key($files, array_flip($ids))), $fileIds);
    }

    public function maxBytes(): int
    {
        return min(config()->integer('communication.max_file_bytes'), $this->files->maxBytes());
    }
}
