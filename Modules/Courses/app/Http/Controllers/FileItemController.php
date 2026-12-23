<?php

declare(strict_types=1);

namespace Modules\Courses\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Response;
use Modules\Courses\Actions\AddFiles;
use Modules\Courses\Actions\UpdateFile;
use Modules\Courses\Contracts\ContentFiles;
use Modules\Courses\Data\FileFormData;
use Modules\Courses\Data\NewFilesData;
use Modules\Courses\Enums\FilePurpose;
use Modules\Courses\Services\ItemPages;
use Modules\Files\Contracts\FileLibrary;
use Modules\Files\Data\FileData;
use Modules\Users\Contracts\CurrentUser;

final readonly class FileItemController
{
    public function __construct(
        private CurrentUser $user,
        private ItemPages $pages,
        private ContentFiles $files,
        private FileLibrary $library,
    ) {}

    public function show(int $item): Response
    {
        $found = $this->pages->open($item, 'file');

        return $this->pages->page('FileItem', $found, route('content.files.edit', $item, false), ['file' => $this->file($item)]);
    }

    public function create(int $section): Response
    {
        return $this->pages->form('FileForm', $this->pages->addTo($section), null, route('content.files.store', $section, false), [
            'maxBytes' => $this->library->maxBytes(),
        ]);
    }

    public function store(int $section, NewFilesData $form, AddFiles $addFiles): RedirectResponse
    {
        $course = $this->pages->addTo($section);
        $addFiles->handle($form, $this->user->id(), $section);

        return $this->pages->saved($course->courseId);
    }

    public function edit(int $item): Response
    {
        $found = $this->pages->edit($item, 'file');

        return $this->pages->form('FileForm', $found->course, $found->item, route('content.files.update', $item, false), [
            'file' => $this->file($item),
            'maxBytes' => $this->library->maxBytes(),
        ]);
    }

    public function update(int $item, FileFormData $form, UpdateFile $updateFile): RedirectResponse
    {
        $found = $this->pages->edit($item, 'file');
        $updateFile->handle($form, $this->user->id(), $item);

        return $this->pages->saved($found->course->courseId);
    }

    private function file(int $itemId): FileData
    {
        return $this->files->ofItems([$itemId], FilePurpose::Main)[$itemId][0];
    }
}
