<?php

declare(strict_types=1);

namespace Modules\Communication\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Communication\Data\PostChangeData;
use Modules\Communication\Models\DiscussionPost;
use Modules\Communication\Models\DiscussionThread;
use Modules\Communication\Services\PostFiles;
use Modules\Communication\Services\WrittenText;

final readonly class EditPost
{
    public function __construct(
        private PostFiles $files,
        private WrittenText $text,
    ) {}

    public function handle(DiscussionPost $post, PostChangeData $form): void
    {
        DB::transaction(function () use ($post, $form): void {
            $post->update([...$this->text->read($form->body), 'edited_at' => now()]);
            $this->files->sync($post->id, $form->fileIds, $post->author_id);

            if ($post->parent_id === null && $form->title !== null) {
                DiscussionThread::query()->whereKey($post->thread_id)->update(['title' => $form->title]);
            }
        });
    }
}
