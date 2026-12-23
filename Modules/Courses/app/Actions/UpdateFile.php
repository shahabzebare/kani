<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Courses\Contracts\ContentFiles;
use Modules\Courses\Contracts\CourseContents;
use Modules\Courses\Data\FileFormData;
use Modules\Courses\Enums\FilePurpose;

final readonly class UpdateFile
{
    public function __construct(
        private CourseContents $contents,
        private ContentFiles $files,
    ) {}

    public function handle(FileFormData $form, int $userId, int $itemId): void
    {
        DB::transaction(function () use ($form, $userId, $itemId): void {
            $this->files->sync($itemId, FilePurpose::Main, [$form->fileId], $userId);
            $this->contents->update($itemId, $form->details);
        });
    }
}
