<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Courses\Contracts\ContentFiles;
use Modules\Courses\Contracts\CourseContents;
use Modules\Courses\Data\ActivityDetailsData;
use Modules\Courses\Data\NewFilesData;
use Modules\Courses\Enums\FilePurpose;
use Modules\Files\Contracts\FileLibrary;
use Modules\Files\Data\FileData;

/**
 * Adds one item for each file, so that a teacher can drop a whole folder of lectures on a section.
 */
final readonly class AddFiles
{
    public function __construct(
        private CourseContents $contents,
        private ContentFiles $files,
        private FileLibrary $library,
    ) {}

    /**
     * @return list<int> the ids of the content items
     */
    public function handle(NewFilesData $form, int $userId, int $sectionId): array
    {
        $details = count($form->fileIds) === 1 ? $form->details : null;

        return DB::transaction(function () use ($form, $userId, $sectionId, $details): array {
            $names = $this->library->findMany($form->fileIds);

            return array_map(function (string $fileId) use ($userId, $sectionId, $details, $names): int {
                $id = $this->contents->add($sectionId, 'file', $details ?? $this->named($names[$fileId] ?? null), $userId);
                $this->files->sync($id, FilePurpose::Main, [$fileId], $userId);

                return $id;
            }, $form->fileIds);
        });
    }

    /**
     * An unknown file is refused a moment later, when it is linked.
     */
    private function named(?FileData $file): ActivityDetailsData
    {
        return new ActivityDetailsData(pathinfo($file->name ?? '-', PATHINFO_FILENAME));
    }
}
