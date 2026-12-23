<?php

declare(strict_types=1);

namespace Modules\Courses\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Response;
use Modules\Courses\Actions\SaveVideo;
use Modules\Courses\Data\VideoFormData;
use Modules\Courses\Models\ContentVideo;
use Modules\Courses\Services\ItemPages;
use Modules\Users\Contracts\CurrentUser;

final readonly class VideoItemController
{
    public function __construct(
        private CurrentUser $user,
        private ItemPages $pages,
        private SaveVideo $saveVideo,
    ) {}

    public function show(int $item): Response
    {
        $found = $this->pages->open($item, 'video');
        $video = ContentVideo::query()->findOrFail($item);

        return $this->pages->page('VideoItem', $found, route('content.videos.edit', $item, false), [
            'videoId' => $video->provider_video_id,
            'startSeconds' => $video->start_seconds,
        ]);
    }

    public function create(int $section): Response
    {
        return $this->pages->form('VideoForm', $this->pages->addTo($section), null, route('content.videos.store', $section, false));
    }

    public function store(int $section, VideoFormData $form): RedirectResponse
    {
        $course = $this->pages->addTo($section);
        $this->saveVideo->handle($form, $this->user->id(), $section);

        return $this->pages->saved($course->courseId);
    }

    public function edit(int $item): Response
    {
        $found = $this->pages->edit($item, 'video');

        return $this->pages->form('VideoForm', $found->course, $found->item, route('content.videos.update', $item, false), [
            'url' => ContentVideo::query()->findOrFail($item)->source_url,
        ]);
    }

    public function update(int $item, VideoFormData $form): RedirectResponse
    {
        $found = $this->pages->edit($item, 'video');
        $this->saveVideo->handle($form, $this->user->id(), $found->item->sectionId, $item);

        return $this->pages->saved($found->course->courseId);
    }
}
