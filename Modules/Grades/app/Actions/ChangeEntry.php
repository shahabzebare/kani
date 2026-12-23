<?php

declare(strict_types=1);

namespace Modules\Grades\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Grades\Data\EntryChangeData;
use Modules\Grades\Enums\EntryAction;
use Modules\Grades\Enums\GradeEventType;
use Modules\Grades\Models\GradeEntry;
use Modules\Grades\Models\GradeItem;
use Modules\Grades\Services\Authors;
use Modules\Grades\Services\EditableMarks;
use Modules\Grades\Services\EffectiveMark;
use Modules\Grades\Services\Gradebooks;
use Modules\Grades\Services\GradeHistory;
use Modules\Grades\Services\InvalidMark;
use Modules\Grades\Services\ReleaseNotices;

/**
 * Changes how one student's mark counts or shows: override, exclude, withhold, absent and feedback.
 */
final readonly class ChangeEntry
{
    public function __construct(
        private Gradebooks $gradebooks,
        private EditableMarks $editable,
        private EffectiveMark $effective,
        private Authors $authors,
        private GradeHistory $history,
        private ReleaseNotices $notices,
    ) {}

    public function handle(GradeItem $column, int $userId, EntryChangeData $change, int $actorId): void
    {
        DB::transaction(function () use ($column, $userId, $change, $actorId): void {
            $item = $this->editable->hold($column);

            if ($change->action->changesMark()) {
                $this->editable->refuseLocked($item, 'action');
            }

            $entry = $this->editable->entries($item, [$userId])[$userId] ?? null;

            if (! $entry instanceof GradeEntry && ! isset($this->editable->students($item->course_id)[$userId])) {
                throw ValidationException::withMessages(['action' => __('grades.error.not_a_student')]);
            }

            if ($change->version !== ($entry->version ?? 0)) {
                throw ValidationException::withMessages(['version' => __('grades.error.changed_meanwhile')]);
            }

            $entry ??= new GradeEntry(['grade_item_id' => $item->id, 'user_id' => $userId, 'is_excluded' => false, 'is_withheld' => false, 'version' => 0]);
            $wasVisible = $this->effective->isVisible($entry, $item);
            [$type, $values, $old, $new] = $this->change($item, $entry, $change, $actorId);

            $values = [...$values, 'version' => $change->version + 1, 'updated_by' => $actorId, 'updated_at' => now()];
            GradeEntry::query()->upsert([['grade_item_id' => $item->id, 'user_id' => $userId, ...$values]], ['grade_item_id', 'user_id'], array_keys($values));
            $this->history->writeMarks($this->authors->of($item->course_id, $actorId), $item, [['userId' => $userId, 'type' => $type, 'old' => $old, 'new' => $new]], $change->reason);

            if (! $wasVisible && $this->effective->isVisible($entry->fill($values), $item)) {
                $this->notices->marks($item, [$userId]);
            }

            $this->gradebooks->marksChanged($item->course_id, [$userId]);
        });
    }

    /**
     * @return array{GradeEventType, array<string, mixed>, array<string, mixed>|null, array<string, mixed>|null} the event, the new values of the row, and what the history says about before and after
     */
    private function change(GradeItem $item, GradeEntry $entry, EntryChangeData $change, int $actorId): array
    {
        $noOverride = ['override_points' => null, 'override_reason' => null, 'overridden_by' => null, 'overridden_at' => null, 'activity_points_at_override' => null];
        $current = $this->effective->points($entry, isLocked: false);
        $before = $current === null ? null : ['points' => $current];

        switch ($change->action) {
            case EntryAction::Override:
                $points = $this->overridePoints($item, $change);

                return [GradeEventType::OverrideSet, [
                    'override_points' => $points,
                    'override_reason' => $change->reason,
                    'overridden_by' => $actorId,
                    'overridden_at' => now(),
                    'activity_points_at_override' => $entry->activity_points,
                    'mark_flag' => null,
                ], $before, ['points' => $points]];

            case EntryAction::ClearOverride:
                return [GradeEventType::OverrideCleared, $noOverride, $before, $entry->activity_points === null ? null : ['points' => $entry->activity_points]];

            case EntryAction::Exclude:
                return [GradeEventType::Excluded, ['is_excluded' => true, 'excluded_reason' => $change->reason, 'exclusion_reason_visible' => $change->isReasonVisible], null, null];

            case EntryAction::Include:
                return [GradeEventType::Included, ['is_excluded' => false, 'excluded_reason' => null, 'exclusion_reason_visible' => false], null, null];

            case EntryAction::Withhold:
                return [GradeEventType::Withheld, ['is_withheld' => true, 'withheld_reason' => $change->reason], null, null];

            case EntryAction::Unwithhold:
                return [GradeEventType::Unwithheld, ['is_withheld' => false, 'withheld_reason' => null], null, null];

            case EntryAction::MarkAbsent:
                // Absent is a mark of its own, so it replaces what the teacher gave before.
                return [GradeEventType::AbsentSet, ['mark_flag' => 'absent', 'manual_points' => null, ...$noOverride], $before, ['flag' => 'absent']];

            case EntryAction::ClearAbsent:
                return [GradeEventType::MarkCleared, ['mark_flag' => null], ['flag' => 'absent'], $entry->activity_points === null ? null : ['points' => $entry->activity_points]];

            case EntryAction::Feedback:
                return [GradeEventType::FeedbackSet, ['feedback' => $change->feedback],
                    $entry->feedback === null ? null : ['feedback' => $entry->feedback],
                    $change->feedback === null ? null : ['feedback' => $change->feedback]];
        }
    }

    private function overridePoints(GradeItem $item, EntryChangeData $change): string
    {
        // In a column made by hand, the teacher just types another mark.
        if ($item->content_item_id === null) {
            throw ValidationException::withMessages(['points' => __('grades.error.no_override')]);
        }

        try {
            return $this->editable->points((string) $change->points, $item);
        } catch (InvalidMark $invalidMark) {
            throw ValidationException::withMessages(['points' => $invalidMark->getMessage()]);
        }
    }
}
