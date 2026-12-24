<?php

declare(strict_types=1);

namespace Modules\Communication\Services;

use Carbon\CarbonImmutable;
use Modules\Communication\Data\PostData;
use Modules\Communication\Data\QuotedPostData;
use Modules\Communication\Models\DiscussionPost;
use Modules\Communication\Models\DiscussionThreadState;
use Modules\Courses\Contracts\CourseMembers;
use Modules\Courses\Enums\CourseRole;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Data\UserSummaryData;

/**
 * A topic: the first post, and one page of the replies in the order they were written.
 */
final readonly class ThreadPage
{
    public const int PER_PAGE = 50;

    public function __construct(
        private CourseMembers $members,
        private PostFiles $files,
        private UserDirectory $users,
        private WrittenText $text,
    ) {}

    /**
     * @param  int|null  $page  null for the page where this person stopped reading
     * @return array{opening: PostData, replies: list<PostData>, page: int, total: int, readUntil: CarbonImmutable}
     */
    public function of(OpenThread $open, ?DiscussionThreadState $state, ?int $page): array
    {
        $replies = DiscussionPost::query()->inThread($open->thread->id)->notDeleted()->replies();
        $total = $replies->clone()->count();
        $page = min(max(1, (int) ceil($total / self::PER_PAGE)), $page ?? $this->firstUnread($open->thread->id, $state?->last_read_at));

        $opening = DiscussionPost::query()->inThread($open->thread->id)->whereNull('parent_id')->sole();
        $shown = array_values($replies->with('parent')->inOrder()->forPage($page, self::PER_PAGE)->get()->all());
        $described = $this->describe($open, $state, [$opening, ...$shown]);

        return [
            'opening' => $described[0],
            'replies' => array_slice($described, 1),
            'page' => $page,
            'total' => $total,
            // Not the present moment: a reply written while the page loaded has to stay new.
            'readUntil' => ($shown === [] ? $opening : $shown[count($shown) - 1])->created_at,
        ];
    }

    private function firstUnread(int $threadId, ?CarbonImmutable $readUntil): int
    {
        if (! $readUntil instanceof CarbonImmutable) {
            return 1;
        }

        $read = DiscussionPost::query()->inThread($threadId)->notDeleted()->replies()->where('created_at', '<=', $readUntil)->count();

        return intdiv($read, self::PER_PAGE) + 1;
    }

    /**
     * @param  non-empty-list<DiscussionPost>  $posts  the first one opened the topic
     * @return non-empty-list<PostData>
     */
    private function describe(OpenThread $open, ?DiscussionThreadState $state, array $posts): array
    {
        $ids = array_map(fn (DiscussionPost $post): int => $post->id, $posts);
        $files = $this->files->of($ids);
        $teachers = $this->members->activeIds($open->in->course->courseId, CourseRole::Teacher);
        $answered = $this->answered($ids);
        $people = $this->users->findMany(array_values(array_unique(array_merge(...array_map(
            fn (DiscussionPost $post): array => [$post->author_id, $post->parent->author_id ?? $post->author_id],
            $posts,
        )))));

        return array_map(fn (DiscussionPost $post): PostData => new PostData(
            id: $post->id,
            author: $people[$post->author_id] ?? null,
            isTeacher: in_array($post->author_id, $teachers, true),
            body: $post->removed_at === null ? $post->body_html : null,
            files: $post->removed_at === null ? $files[$post->id] : [],
            createdAt: $post->created_at,
            editedAt: $post->edited_at,
            replyTo: $this->quote($post->parent, $people),
            isNew: $this->isNew($post, $open->in->userId, $state?->last_read_at),
            canEdit: $open->in->canEdit($open->thread, $post),
            canDelete: $open->in->canDelete($open->thread, $post, in_array($post->id, $answered, true)),
        ), $posts);
    }

    /**
     * @param  array<int, UserSummaryData>  $people
     */
    private function quote(?DiscussionPost $parent, array $people): ?QuotedPostData
    {
        // Every reply answers the topic. Only an answer to another reply needs a quote.
        if (! $parent instanceof DiscussionPost || $parent->parent_id === null) {
            return null;
        }

        return new QuotedPostData(
            id: $parent->id,
            author: $people[$parent->author_id]->name ?? '',
            excerpt: $parent->removed_at === null ? $this->text->excerpt($parent->body_text) : null,
        );
    }

    private function isNew(DiscussionPost $post, int $userId, ?CarbonImmutable $readUntil): bool
    {
        // Somebody who opens a topic for the first time doesn't need a mark on every post.
        return $readUntil instanceof CarbonImmutable && $post->author_id !== $userId && $post->created_at->greaterThan($readUntil);
    }

    /**
     * @param  list<int>  $ids
     * @return list<int> those with a reply
     */
    private function answered(array $ids): array
    {
        $found = DiscussionPost::query()->notDeleted()->whereIntegerInRaw('parent_id', $ids)->distinct()->pluck('parent_id')->all();

        return array_values(array_filter($found, is_int(...)));
    }
}
