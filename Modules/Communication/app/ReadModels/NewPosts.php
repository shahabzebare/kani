<?php

declare(strict_types=1);

namespace Modules\Communication\ReadModels;

use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/**
 * Counts the posts a person hasn't read, for a whole list in one query. Their own posts and old ones never count.
 */
final readonly class NewPosts
{
    /**
     * @param  list<int>  $boardIds
     * @return array<int, int> keyed by board id. Boards without new posts are left out
     */
    public function inBoards(array $boardIds, int $userId): array
    {
        return $this->count('t.board_id', $userId, fn (Builder $query): Builder => $query->whereIntegerInRaw('t.board_id', $boardIds));
    }

    /**
     * @param  list<int>  $threadIds
     * @return array<int, int> keyed by thread id. Topics without new posts are left out
     */
    public function inThreads(array $threadIds, int $userId): array
    {
        return $this->count('t.id', $userId, fn (Builder $query): Builder => $query->whereIntegerInRaw('t.id', $threadIds));
    }

    /**
     * @param  literal-string  $key
     * @param  callable(Builder): Builder  $filter
     * @return array<int, int>
     */
    private function count(string $key, int $userId, callable $filter): array
    {
        $since = now()->subDays(config()->integer('communication.new_for_days'));

        $rows = $filter(DB::table('discussion_threads as t'))
            ->join('discussion_posts as p', 'p.thread_id', '=', 't.id')
            ->leftJoin('discussion_thread_states as s', fn (JoinClause $join): JoinClause => $join->on('s.thread_id', '=', 't.id')->where('s.user_id', $userId))
            ->whereNull('t.deleted_at')
            ->where('t.last_post_at', '>', $since)
            ->whereRaw('p.deleted_at is null and p.removed_at is null')
            ->where('p.author_id', '<>', $userId)
            // greatest() skips the null of someone who never opened the topic.
            ->whereRaw('p.created_at > greatest(s.last_read_at, ?)', [$since])
            ->groupBy($key)
            ->selectRaw("{$key} as id, count(*) as new")
            ->get();

        $counts = [];

        /** @var object{id: int, new: int} $row */
        foreach ($rows as $row) {
            $counts[$row->id] = $row->new;
        }

        return $counts;
    }
}
