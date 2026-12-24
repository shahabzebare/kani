<?php

declare(strict_types=1);

namespace Modules\Communication\ReadModels;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Communication\Data\BoardRowData;
use Modules\Courses\Data\CourseAccessData;
use Modules\Users\Enums\Ability;

/**
 * The discussions of a course, in the order of the course page.
 */
final readonly class CourseBoards
{
    public function __construct(private NewPosts $newPosts) {}

    /**
     * @return list<BoardRowData>
     */
    public function of(CourseAccessData $course, int $userId): array
    {
        $rows = DB::table('content_items as i')
            ->join('discussion_boards as b', 'b.id', '=', 'i.id')
            ->join('course_sections as s', 's.id', '=', 'i.section_id')
            ->leftJoinLateral(
                DB::table('discussion_threads as t')->whereColumn('t.board_id', 'b.id')->whereNull('t.deleted_at')->selectRaw('count(*) as topics, max(t.last_post_at) as last_post_at'),
                'totals',
            )
            ->where('i.course_id', $course->courseId)
            ->whereRaw('i.deleted_at is null and s.deleted_at is null')
            ->unless($course->can(Ability::ViewHiddenCourses), fn (Builder $query): Builder => $query->whereRaw('i.is_visible and s.is_visible'))
            ->orderBy('s.position')
            ->orderBy('i.position')
            ->get(['i.id', 'i.title', DB::raw('(i.is_visible and s.is_visible) as is_visible'), 'totals.topics', 'totals.last_post_at']);

        $new = $this->newPosts->inBoards(array_values(array_filter($rows->pluck('id')->all(), is_int(...))), $userId);
        $boards = [];

        /** @var object{id: int, title: string, is_visible: bool, topics: int, last_post_at: string|null} $row */
        foreach ($rows as $row) {
            $boards[] = new BoardRowData(
                id: $row->id,
                title: $row->title,
                isVisible: $row->is_visible,
                topics: $row->topics,
                newPosts: $new[$row->id] ?? 0,
                lastPostAt: $row->last_post_at === null ? null : CarbonImmutable::parse($row->last_post_at),
                url: route('discussions.show', $row->id, false),
            );
        }

        return $boards;
    }
}
