<?php

declare(strict_types=1);

namespace Modules\Communication\ReadModels;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Communication\Enums\Follow;
use Modules\Communication\Models\DiscussionPost;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberStatus;
use Modules\Users\Enums\AccountStatus;

/**
 * Who is notified of a post: the teachers of a new topic, and those who follow the topic of a reply. Only people who can
 * open the discussion now.
 */
final readonly class PostFollowers
{
    /**
     * @return list<int> user ids, without the author
     */
    public function of(DiscussionPost $post): array
    {
        $ids = DB::table('discussion_threads as t')
            ->join('content_items as i', 'i.id', '=', 't.board_id')
            ->join('course_sections as s', 's.id', '=', 'i.section_id')
            ->join('courses as c', 'c.id', '=', 'i.course_id')
            ->join('course_members as m', 'm.course_id', '=', 'c.id')
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->where('t.id', $post->thread_id)
            ->whereRaw('i.deleted_at is null and s.deleted_at is null and c.deleted_at is null and c.archived_at is null')
            ->where('m.status', MemberStatus::Active->value)
            ->whereRaw('coalesce(m.starts_at <= now(), true) and coalesce(m.ends_at > now(), true)')
            ->where('u.status', AccountStatus::Active->value)
            ->where('u.id', '<>', $post->author_id)
            ->where(fn (Builder $query): Builder => $query
                ->where('m.role', '<>', CourseRole::Student->value)
                ->orWhereRaw('(i.is_visible and s.is_visible and c.is_visible)'))
            ->when(
                $post->parent_id === null,
                fn (Builder $query): Builder => $query->whereIn('m.role', [CourseRole::Teacher->value, CourseRole::Assistant->value]),
                fn (Builder $query): Builder => $query->whereExists(DB::table('discussion_thread_states as f')
                    ->whereColumn('f.thread_id', 't.id')
                    ->whereColumn('f.user_id', 'u.id')
                    ->where('f.follow', Follow::Following->value)
                    ->where('f.followed_at', '<=', $post->created_at)),
            )
            ->orderBy('u.id')
            ->pluck('u.id');

        return array_values(array_filter($ids->all(), is_int(...)));
    }
}
