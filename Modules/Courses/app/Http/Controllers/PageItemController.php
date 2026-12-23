<?php

declare(strict_types=1);

namespace Modules\Courses\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Response;
use Modules\Courses\Actions\SavePage;
use Modules\Courses\Data\PageFormData;
use Modules\Courses\Models\ContentPage;
use Modules\Courses\Services\ItemPages;
use Modules\Users\Contracts\CurrentUser;

final readonly class PageItemController
{
    public function __construct(
        private CurrentUser $user,
        private ItemPages $pages,
        private SavePage $savePage,
    ) {}

    public function show(int $item): Response
    {
        $found = $this->pages->open($item, 'page');
        $page = ContentPage::query()->findOrFail($item);

        return $this->pages->page('PageItem', $found, route('content.pages.edit', $item, false), [
            'body' => $page->body,
            'showLastModified' => $page->show_last_modified,
        ]);
    }

    public function create(int $section): Response
    {
        return $this->pages->form('PageForm', $this->pages->addTo($section), null, route('content.pages.store', $section, false));
    }

    public function store(int $section, PageFormData $form): RedirectResponse
    {
        $course = $this->pages->addTo($section);
        $this->savePage->handle($form, $this->user->id(), $section);

        return $this->pages->saved($course->courseId);
    }

    public function edit(int $item): Response
    {
        $found = $this->pages->edit($item, 'page');
        $page = ContentPage::query()->findOrFail($item);

        return $this->pages->form('PageForm', $found->course, $found->item, route('content.pages.update', $item, false), [
            'body' => $page->body,
            'showLastModified' => $page->show_last_modified,
        ]);
    }

    public function update(int $item, PageFormData $form): RedirectResponse
    {
        $found = $this->pages->edit($item, 'page');
        $this->savePage->handle($form, $this->user->id(), $found->item->sectionId, $item);

        return $this->pages->saved($found->course->courseId);
    }
}
