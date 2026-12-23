<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Courses\Contracts\CourseContents;
use Modules\Courses\Data\VideoFormData;
use Modules\Courses\Models\ContentVideo;
use Modules\Courses\Services\YouTubeAddress;

final readonly class SaveVideo
{
    public function __construct(
        private CourseContents $contents,
        private YouTubeAddress $address,
    ) {}

    /**
     * Changes the video of $itemId, or adds a new one to $sectionId.
     *
     * @return int the content item's id
     */
    public function handle(VideoFormData $form, int $userId, int $sectionId, ?int $itemId = null): int
    {
        $video = $this->address->parse($form->url)
            ?? throw ValidationException::withMessages(['url' => __('courses.not_youtube')]);

        return DB::transaction(function () use ($form, $userId, $sectionId, $itemId, $video): int {
            $id = $itemId ?? $this->contents->add($sectionId, 'video', $form->details, $userId);
            ContentVideo::query()->updateOrCreate(['id' => $id], [
                'provider' => 'youtube',
                'provider_video_id' => $video['id'],
                'start_seconds' => $video['start'],
                'source_url' => $form->url,
            ]);

            if ($itemId !== null) {
                $this->contents->update($id, $form->details);
            }

            return $id;
        });
    }
}
