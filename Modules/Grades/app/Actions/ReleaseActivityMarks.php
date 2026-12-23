<?php

declare(strict_types=1);

namespace Modules\Grades\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Grades\Events\MarksReleased;
use Modules\Grades\Models\GradeItem;
use Modules\Grades\Services\Authors;
use Modules\Grades\Services\ColumnVisibility;
use Modules\Grades\Services\Gradebooks;

/**
 * Shows the marks of an activity to their students, or hides them again.
 */
final readonly class ReleaseActivityMarks
{
    private const string SQL = <<<'SQL'
        WITH target AS (
            SELECT user_id FROM grade_entries
            WHERE grade_item_id = ? AND activity_status IS NOT NULL AND (activity_released_at IS NULL) = ?
                AND (?::jsonb IS NULL OR user_id IN (SELECT value::bigint FROM jsonb_array_elements_text(?::jsonb)))
            ORDER BY user_id
            FOR UPDATE
        ), changed AS (
            UPDATE grade_entries entry
            SET activity_released_at = CASE WHEN ? THEN now() END, version = entry.version + 1, updated_at = now()
            FROM target WHERE entry.grade_item_id = ? AND entry.user_id = target.user_id
            RETURNING entry.user_id, entry.activity_points
        ), history AS (
            INSERT INTO grade_events (course_id, grade_item_id, user_id, actor_id, actor_role, request_id, source, event_type, new_value)
            SELECT ?, ?, user_id, ?, ?, ?, ?, ?, jsonb_build_object('points', activity_points) FROM changed ORDER BY user_id
        )
        SELECT user_id, activity_points IS NOT NULL AS has_points FROM changed
        SQL;

    public function __construct(
        private Gradebooks $gradebooks,
        private Authors $authors,
        private ColumnVisibility $visibility,
    ) {}

    /**
     * @param  list<int>|null  $userIds
     */
    public function handle(int $contentItemId, ?array $userIds, bool $release, string $source, ?int $actorId): void
    {
        $item = GradeItem::query()->ofActivities([$contentItemId])->first();

        if (! $item instanceof GradeItem) {
            return;
        }

        $students = $userIds === null ? null : json_encode($userIds, JSON_THROW_ON_ERROR);
        $author = $this->authors->of($item->course_id, $actorId, $source);

        DB::transaction(function () use ($item, $students, $release, $author): void {
            /** @var list<object{user_id: int, has_points: bool}> $changed */
            $changed = DB::select(self::SQL, [
                $item->id, $release, $students, $students, $release, $item->id,
                $item->course_id, $item->id, $author->userId, $author->role, $author->requestId, $author->source, $release ? 'released' : 'hidden',
            ]);

            if ($changed === []) {
                return;
            }

            $marked = array_column(array_filter($changed, fn (object $row): bool => $row->has_points), 'user_id');

            if ($release && $marked !== [] && $this->visibility->isShown($item)) {
                event(new MarksReleased($item->course_id, $item->id, $item->content_item_id, $marked));
            }

            $this->gradebooks->changed($item->course_id);
        });
    }
}
