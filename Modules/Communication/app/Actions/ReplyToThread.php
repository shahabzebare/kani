<?php

declare(strict_types=1);

namespace Modules\Communication\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Communication\Data\ReplyData;
use Modules\Communication\Models\DiscussionPost;
use Modules\Communication\Models\DiscussionThread;
use Modules\Communication\Queries\DiscussionPostQuery;
use Modules\Communication\Services\OpenThread;
use Modules\Communication\Services\WritePost;

final readonly class ReplyToThread
{
    public function __construct(private WritePost $writePost) {}

    /**
     * @throws ValidationException when the topic was locked or the post deleted while this person was writing
     */
    public function handle(OpenThread $open, ReplyData $form): DiscussionPost
    {
        return DB::transaction(function () use ($open, $form): DiscussionPost {
            $thread = DiscussionThread::query()->notDeleted()->lockForUpdate()->findOrFail($open->thread->id);

            throw_unless($open->in->canReply($thread), ValidationException::withMessages(['body' => __('discussions.locked')]));

            $parent = DiscussionPost::query()->inThread($thread->id)->readable()
                ->when($form->replyTo === null, fn (DiscussionPostQuery $query): DiscussionPostQuery => $query->whereNull('parent_id'), fn (DiscussionPostQuery $query): DiscussionPostQuery => $query->whereKey($form->replyTo))
                ->first() ?? throw ValidationException::withMessages(['body' => __('discussions.reply_gone')]);

            return $this->writePost->write($thread->id, $parent->id, $open->in->userId, $form->body, $form->fileIds);
        });
    }
}
