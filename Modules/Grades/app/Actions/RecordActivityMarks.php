<?php

declare(strict_types=1);

namespace Modules\Grades\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Grades\Data\ActivityMarkData;
use Modules\Grades\Events\MarksReleased;
use Modules\Grades\Models\GradeItem;
use Modules\Grades\Services\Authors;
use Modules\Grades\Services\ColumnVisibility;
use Modules\Grades\Services\Gradebooks;

/**
 * Takes over the marks of an activity: one statement for the marks and their history, however many there are.
 */
final readonly class RecordActivityMarks
{
    /**
     * "sent" locks the rows it replaces in the order of the students, so two calls for the same students can't block
     * each other. Rows that stay the same are not touched.
     */
    private const string SQL = <<<'SQL'
        WITH sent AS (
            SELECT * FROM jsonb_to_recordset(?::jsonb) AS mark (user_id bigint, points numeric(8, 3), status text, released_at timestamptz)
        ), old AS (
            SELECT entry.user_id, entry.activity_points, entry.activity_released_at
            FROM grade_entries entry JOIN sent USING (user_id)
            WHERE entry.grade_item_id = ?
            ORDER BY entry.user_id
            FOR UPDATE OF entry
        ), changed AS (
            INSERT INTO grade_entries AS entry (grade_item_id, user_id, activity_points, activity_status, activity_updated_at, activity_released_at)
            SELECT ?, sent.user_id, sent.points, sent.status, now(), sent.released_at
            FROM sent LEFT JOIN old USING (user_id)
            ORDER BY sent.user_id
            ON CONFLICT (grade_item_id, user_id) DO UPDATE SET
                activity_points = excluded.activity_points,
                activity_status = excluded.activity_status,
                activity_updated_at = excluded.activity_updated_at,
                activity_released_at = excluded.activity_released_at,
                version = entry.version + 1,
                updated_by = null,
                updated_at = now()
            WHERE (entry.activity_points, entry.activity_status, entry.activity_released_at)
                IS DISTINCT FROM (excluded.activity_points, excluded.activity_status, excluded.activity_released_at)
            RETURNING user_id, activity_points, activity_status, activity_released_at
        ), history AS (
            INSERT INTO grade_events (course_id, grade_item_id, user_id, actor_id, actor_role, request_id, source, event_type, old_value, new_value)
            SELECT ?, ?, changed.user_id, ?, ?, ?, ?,
                CASE
                    WHEN changed.activity_points IS NOT DISTINCT FROM old.activity_points
                        THEN CASE WHEN changed.activity_released_at IS NULL THEN 'hidden' ELSE 'released' END
                    WHEN changed.activity_points IS NULL THEN 'mark_cleared'
                    ELSE 'mark_set'
                END,
                CASE WHEN old.activity_points IS NOT NULL THEN jsonb_build_object('points', old.activity_points) END,
                jsonb_build_object('points', changed.activity_points, 'status', changed.activity_status, 'released', changed.activity_released_at IS NOT NULL)
            FROM changed LEFT JOIN old USING (user_id)
            WHERE changed.activity_points IS DISTINCT FROM old.activity_points
                OR (changed.activity_released_at IS NULL) <> (old.activity_released_at IS NULL)
            ORDER BY changed.user_id
        )
        SELECT changed.user_id,
            changed.activity_points IS NOT NULL AND changed.activity_released_at IS NOT NULL AND old.activity_released_at IS NULL AS is_new_to_student
        FROM changed LEFT JOIN old USING (user_id)
        SQL;

    public function __construct(
        private Gradebooks $gradebooks,
        private Authors $authors,
        private ColumnVisibility $visibility,
    ) {}

    /**
     * @param  list<ActivityMarkData>  $marks
     */
    public function handle(int $contentItemId, array $marks, string $source, ?int $actorId): void
    {
        $item = $marks === [] ? null : GradeItem::query()->ofActivities([$contentItemId])->first();

        if (! $item instanceof GradeItem) {
            return;
        }

        $sent = json_encode(array_map(fn (ActivityMarkData $mark): array => [
            'user_id' => $mark->userId,
            'points' => $mark->points,
            'status' => $mark->status->value,
            'released_at' => $mark->releasedAt?->toIso8601ZuluString('microsecond'),
        ], $marks), JSON_THROW_ON_ERROR);
        $author = $this->authors->of($item->course_id, $actorId, $source);

        DB::transaction(function () use ($item, $sent, $author): void {
            /** @var list<object{user_id: int, is_new_to_student: bool}> $changed */
            $changed = DB::select(self::SQL, [
                $sent, $item->id, $item->id,
                $item->course_id, $item->id, $author->userId, $author->role, $author->requestId, $author->source,
            ]);

            if ($changed === []) {
                return;
            }

            $released = array_column(array_filter($changed, fn (object $row): bool => $row->is_new_to_student), 'user_id');

            if ($released !== [] && $this->visibility->isShown($item)) {
                event(new MarksReleased($item->course_id, $item->id, $item->content_item_id, $released));
            }

            $this->gradebooks->changed($item->course_id);
        });
    }
}
