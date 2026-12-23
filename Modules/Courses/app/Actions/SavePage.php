<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Core\Contracts\RichText;
use Modules\Courses\Contracts\ContentFiles;
use Modules\Courses\Contracts\CourseContents;
use Modules\Courses\Data\PageFormData;
use Modules\Courses\Enums\FilePurpose;
use Modules\Courses\Models\ContentPage;

final readonly class SavePage
{
    public function __construct(
        private CourseContents $contents,
        private ContentFiles $files,
        private RichText $richText,
    ) {}

    /**
     * Changes the page of $itemId, or adds a new one to $sectionId.
     *
     * @return int the content item's id
     */
    public function handle(PageFormData $form, int $userId, int $sectionId, ?int $itemId = null): int
    {
        $body = $this->richText->clean($form->body, images: true)
            ?? throw ValidationException::withMessages(['body' => __('courses.page_empty')]);

        return DB::transaction(function () use ($form, $userId, $sectionId, $itemId, $body): int {
            $id = $itemId ?? $this->contents->add($sectionId, 'page', $form->details, $userId);

            if ($itemId !== null) {
                $this->contents->update($id, $form->details);
            }

            $this->files->sync($id, FilePurpose::Embedded, $this->richText->imageIds($body), $userId);
            ContentPage::query()->updateOrCreate(['id' => $id], ['body' => $body, 'show_last_modified' => $form->showLastModified]);

            return $id;
        });
    }
}
