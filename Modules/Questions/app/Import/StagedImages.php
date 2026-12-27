<?php

declare(strict_types=1);

namespace Modules\Questions\Import;

use finfo;
use Illuminate\Support\Number;
use Modules\Core\Data\TemporaryFile;
use Modules\Files\Contracts\FileLibrary;
use Modules\Questions\Enums\ImportNote;
use Modules\Questions\Models\ImportFile;
use Modules\Questions\Services\QuestionFiles;

/**
 * Keeps the images of one import as files. The same picture is kept once, however many questions show it.
 */
final class StagedImages
{
    private const int MOST_BYTES = 5 * 1024 * 1024;

    /** Read from the contents. SVG isn't here, because it can hold a program. */
    private const array EXTENSIONS = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/gif' => 'gif', 'image/webp' => 'webp'];

    /** @var array<string, string> file id by the hash of the contents */
    private array $ids = [];

    public function __construct(
        private readonly FileLibrary $files,
        private readonly int $batchId,
        private readonly int $userId,
    ) {}

    /**
     * @param  string  $base64  the contents
     * @return string|null the address of the image, or null with a note when it can't be used
     */
    public function keep(string $name, string $base64, Notes $notes): ?string
    {
        if (mb_strlen($base64) > self::MOST_BYTES * 1.4) {
            $notes->add(ImportNote::ImageTooBig, ['name' => $name, 'max' => Number::fileSize(self::MOST_BYTES)]);

            return null;
        }

        $bytes = base64_decode($base64);
        $extension = self::EXTENSIONS[(string) new finfo(FILEINFO_MIME_TYPE)->buffer($bytes)] ?? null;

        if ($extension === null) {
            $notes->add(ImportNote::FileLeftOut, ['name' => $name]);

            return null;
        }

        return '/files/'.($this->ids[hash('sha256', $bytes)] ??= $this->store(pathinfo($name, PATHINFO_FILENAME).'.'.$extension, $bytes));
    }

    /**
     * @param  list<string>  $fileIds
     * @return array<string, string> hash of the contents by file id
     */
    public function hashes(array $fileIds): array
    {
        return array_flip(array_intersect($this->ids, $fileIds));
    }

    private function store(string $name, string $bytes): string
    {
        $file = new TemporaryFile;
        file_put_contents($file->path, $bytes);
        $id = $this->files->add($file->path, $name, QuestionFiles::TABLE, $this->userId)->id;
        ImportFile::query()->insert(['batch_id' => $this->batchId, 'file_id' => $id]);

        return $id;
    }
}
