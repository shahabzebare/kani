<?php

declare(strict_types=1);

namespace Modules\Grades\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Grades\Enums\GradeEventType;
use Modules\Grades\Models\GradeEntry;
use Modules\Grades\Models\GradeItem;
use Modules\Grades\Services\Authors;
use Modules\Grades\Services\EffectiveMark;
use Modules\Grades\Services\Gradebooks;
use Modules\Grades\Services\GradeHistory;

/**
 * Freezes the marks of a column as they are, so that nobody changes them by accident, not even a quiz that is graded
 * again. Unlocking brings the current marks back.
 */
final readonly class SetLock
{
    public function __construct(
        private Gradebooks $gradebooks,
        private Authors $authors,
        private GradeHistory $history,
    ) {}

    public function handle(GradeItem $column, bool $isLocked, ?string $reason, ?int $actorId): void
    {
        $this->gradebooks->edit($column->course_id, function () use ($column, $isLocked, $reason, $actorId): void {
            $item = GradeItem::query()->notDeleted()->lock('for no key update')->findOrFail($column->id);

            if (($item->locked_at !== null) === $isLocked) {
                return;
            }

            $item->update(['locked_at' => $isLocked ? now() : null, 'locked_by' => $isLocked ? $actorId : null, 'lock_at' => null]);
            GradeEntry::query()->inColumns([$item->id])->update(['locked_points' => $isLocked ? DB::raw(EffectiveMark::SQL) : null]);
            $this->history->write($this->authors->of($item->course_id, $actorId, $actorId === null ? 'schedule' : 'gradebook'),
                $isLocked ? GradeEventType::Locked : GradeEventType::Unlocked, $item->course_id, $item->id, reason: $reason);
        });
    }
}
