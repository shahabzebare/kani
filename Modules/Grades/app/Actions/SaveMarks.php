<?php

declare(strict_types=1);

namespace Modules\Grades\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Grades\Data\TypedMarkData;
use Modules\Grades\Enums\GradeEventType;
use Modules\Grades\Models\GradeEntry;
use Modules\Grades\Models\GradeItem;
use Modules\Grades\Services\Authors;
use Modules\Grades\Services\EditableMarks;
use Modules\Grades\Services\Gradebooks;
use Modules\Grades\Services\GradeHistory;
use Modules\Grades\Services\InvalidMark;
use Modules\Grades\Services\MarksSaved;
use Modules\Grades\Services\ReleaseNotices;

/**
 * Saves the marks a teacher typed or pasted into a column made by hand. The good ones are saved even if others are not.
 */
final readonly class SaveMarks
{
    public function __construct(
        private Gradebooks $gradebooks,
        private EditableMarks $editable,
        private Authors $authors,
        private GradeHistory $history,
        private ReleaseNotices $notices,
    ) {}

    /**
     * @param  list<TypedMarkData>  $marks
     */
    public function handle(GradeItem $column, array $marks, int $actorId): MarksSaved
    {
        return DB::transaction(function () use ($column, $marks, $actorId): MarksSaved {
            $item = $this->editable->hold($column);
            $this->editable->refuseLocked($item);

            if ($item->content_item_id !== null) {
                throw ValidationException::withMessages(['marks' => __('grades.error.activity_marks')]);
            }

            $students = $this->editable->students($item->course_id);
            $entries = $this->editable->entries($item, array_map(fn (TypedMarkData $mark): int => $mark->userId, $marks));
            $rows = [];
            $changes = [];
            $errors = [];
            $conflicts = [];
            $new = [];

            foreach ($marks as $mark) {
                $entry = $entries[$mark->userId] ?? null;

                if (! isset($students[$mark->userId])) {
                    $errors[$mark->userId] = __('grades.error.not_a_student');

                    continue;
                }

                if ($mark->version !== ($entry->version ?? 0)) {
                    $conflicts[] = $mark->userId;

                    continue;
                }

                try {
                    $points = $mark->points === null || mb_trim($mark->points) === '' ? null : $this->editable->points($mark->points, $item);
                } catch (InvalidMark $invalid) {
                    $errors[$mark->userId] = $invalid->getMessage();

                    continue;
                }

                $before = $entry?->manual_points;

                if ($points === $before && $entry?->mark_flag === null) {
                    continue;
                }

                $rows[] = [
                    'grade_item_id' => $item->id,
                    'user_id' => $mark->userId,
                    'manual_points' => $points,
                    'out_of' => $item->max_points,
                    'mark_flag' => null,
                    'version' => $mark->version + 1,
                    'updated_by' => $actorId,
                    'updated_at' => now(),
                ];
                $changes[] = [
                    'userId' => $mark->userId,
                    'type' => $points === null ? GradeEventType::MarkCleared : GradeEventType::MarkSet,
                    'old' => $entry?->mark_flag !== null ? ['flag' => $entry->mark_flag] : ($before === null ? null : ['points' => $before]),
                    'new' => $points === null ? null : ['points' => $points],
                ];

                if ($before === null && $points !== null && $entry?->is_withheld !== true) {
                    $new[] = $mark->userId;
                }
            }

            $saved = array_column($rows, 'user_id');

            if ($rows !== []) {
                GradeEntry::query()->upsert($rows, ['grade_item_id', 'user_id'], ['manual_points', 'out_of', 'mark_flag', 'version', 'updated_by', 'updated_at']);
                $this->history->writeMarks($this->authors->of($item->course_id, $actorId), $item, $changes);
                $this->notices->marks($item, $new);
                $this->gradebooks->marksChanged($item->course_id, $saved);
            }

            return new MarksSaved($saved, $errors, $conflicts);
        });
    }
}
