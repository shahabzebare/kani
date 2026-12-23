<?php

declare(strict_types=1);

namespace Modules\Courses\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Response;
use Modules\Courses\Actions\SaveLink;
use Modules\Courses\Data\LinkFormData;
use Modules\Courses\Models\ContentLink;
use Modules\Courses\Services\ItemPages;
use Modules\Users\Contracts\CurrentUser;

final readonly class LinkItemController
{
    public function __construct(
        private CurrentUser $user,
        private ItemPages $pages,
        private SaveLink $saveLink,
    ) {}

    /**
     * Goes straight to the site, so that a link on the course page costs one tap.
     */
    public function show(int $item): RedirectResponse
    {
        $this->pages->open($item, 'link');

        return redirect()->away(ContentLink::query()->findOrFail($item)->url);
    }

    public function create(int $section): Response
    {
        return $this->pages->form('LinkForm', $this->pages->addTo($section), null, route('content.links.store', $section, false));
    }

    public function store(int $section, LinkFormData $form): RedirectResponse
    {
        $course = $this->pages->addTo($section);
        $this->saveLink->handle($form, $this->user->id(), $section);

        return $this->pages->saved($course->courseId);
    }

    public function edit(int $item): Response
    {
        $found = $this->pages->edit($item, 'link');
        $link = ContentLink::query()->findOrFail($item);

        return $this->pages->form('LinkForm', $found->course, $found->item, route('content.links.update', $item, false), [
            'url' => $link->url,
            'openIn' => $link->open_in,
        ]);
    }

    public function update(int $item, LinkFormData $form): RedirectResponse
    {
        $found = $this->pages->edit($item, 'link');
        $this->saveLink->handle($form, $this->user->id(), $found->item->sectionId, $item);

        return $this->pages->saved($found->course->courseId);
    }
}
