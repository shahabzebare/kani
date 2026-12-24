<?php

declare(strict_types=1);

namespace Tests\Support;

use Modules\Communication\Models\Announcement;
use Modules\Communication\Models\DiscussionBoard;
use Modules\Communication\Models\DiscussionPost;
use Modules\Communication\Models\DiscussionThread;
use Modules\Communication\Services\ThreadTotals;
use Modules\Courses\Models\ContentItem;
use Modules\Courses\Models\Course;
use Modules\Users\Models\User;

/**
 * Announcements and discussions, for tests.
 */
final class Talk
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function announcement(User $author, Course $course, array $attributes = []): Announcement
    {
        return Announcement::factory()->createOne(['author_id' => $author->id, 'course_id' => $course->id, ...$attributes])->refresh();
    }

    /**
     * An announcement outside courses, for the whole university unless you name a unit.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function news(User $author, ?int $orgUnitId = null, array $attributes = []): Announcement
    {
        return Announcement::factory()->createOne([
            'author_id' => $author->id,
            'scope' => $orgUnitId === null ? 'site' : 'org_unit',
            'org_unit_id' => $orgUnitId,
            ...$attributes,
        ])->refresh();
    }

    /**
     * @param  array<string, mixed>  $item
     */
    public static function board(Course $course, string $mode = 'open', array $item = []): DiscussionBoard
    {
        $content = ContentItem::factory()->in(Campus::section($course))->createOne(['type' => 'discussion', 'title' => 'Questions', ...$item]);

        return DiscussionBoard::factory()->createOne(['id' => $content->id, 'mode' => $mode])->refresh();
    }

    /**
     * A topic with its first post.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function thread(DiscussionBoard $board, User $author, array $attributes = []): DiscussionThread
    {
        $thread = DiscussionThread::factory()->createOne(['board_id' => $board->id, 'author_id' => $author->id, ...$attributes]);
        DiscussionPost::factory()->createOne(['thread_id' => $thread->id, 'author_id' => $author->id]);
        resolve(ThreadTotals::class)->refresh($thread->id);

        return $thread->refresh();
    }

    /**
     * Answers the topic, or one reply in it.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function reply(DiscussionThread $thread, User $author, ?DiscussionPost $to = null, array $attributes = []): DiscussionPost
    {
        $post = DiscussionPost::factory()->createOne([
            'thread_id' => $thread->id,
            'author_id' => $author->id,
            'parent_id' => ($to ?? self::opening($thread))->id,
            ...$attributes,
        ]);
        resolve(ThreadTotals::class)->refresh($thread->id);

        return $post->refresh();
    }

    public static function opening(DiscussionThread $thread): DiscussionPost
    {
        return DiscussionPost::query()->inThread($thread->id)->whereNull('parent_id')->sole();
    }
}
