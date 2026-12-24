<?php

declare(strict_types=1);

namespace Modules\Grades\Actions;

use BcMath\Number;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Grades\Data\ActivityColumnData;
use Modules\Grades\Enums\GradeEventType;
use Modules\Grades\Enums\ReleaseState;
use Modules\Grades\Models\GradeCategory;
use Modules\Grades\Models\GradeEntry;
use Modules\Grades\Models\GradeItem;
use Modules\Grades\Services\Authors;
use Modules\Grades\Services\Gradebooks;
use Modules\Grades\Services\GradeHistory;
use Modules\Grades\Services\Placement;

final readonly class SaveActivityColumn
{
    public function __construct(
        private Gradebooks $gradebooks,
        private Authors $authors,
        private GradeHistory $history,
        private Placement $placement,
    ) {}

    public function handle(int $contentItemId, int $courseId, ?ActivityColumnData $column, ?int $actorId): void
    {
        DB::transaction(function () use ($contentItemId, $courseId, $column, $actorId): void {
            $item = GradeItem::query()->ofActivities([$contentItemId])->lockForUpdate()->first();
            $before = $item instanceof GradeItem && $item->deleted_at === null ? $this->facts($item) : null;

            if ($column instanceof ActivityColumnData) {
                $this->gradebooks->open($courseId);
                $this->validate($column, $courseId, $item);
                $item = $this->save($item ?? new GradeItem(['content_item_id' => $contentItemId, 'course_id' => $courseId, 'release_state' => ReleaseState::Released]), $column, $before === null);
            } elseif ($before === null) {
                return;
            } else {
                $this->refuseLocked($item);
                $item->update(['deleted_at' => now()]);
            }

            $after = $column instanceof ActivityColumnData ? $this->facts($item) : null;

            if ($after === $before) {
                return;
            }

            $this->history->write($this->authors->of($courseId, $actorId), match (true) {
                $before === null => GradeEventType::ItemCreated,
                $after === null => GradeEventType::ItemRemoved,
                default => GradeEventType::ItemChanged,
            }, $courseId, $item->id, old: $before, new: $after);
            $this->gradebooks->changed($courseId);
        });
    }

    private function save(GradeItem $item, ActivityColumnData $column, bool $isNew): GradeItem
    {
        $courseId = $item->course_id;
        $categoryId = $column->categoryId ?? ($isNew ? GradeCategory::query()->root($courseId)->sole()->id : $item->category_id);

        if ($isNew || $categoryId !== $item->category_id) {
            $item->fill(['category_id' => $categoryId, 'position' => $this->placement->next($categoryId)]);
        }

        $item->fill(['max_points' => $column->maxPoints, 'pass_points' => $column->passPoints, 'deleted_at' => null])->save();

        return $item;
    }

    private function validate(ActivityColumnData $column, int $courseId, ?GradeItem $item): void
    {
        Validator::make($column->toArray(), [
            'maxPoints' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'max:1000'],
            'passPoints' => ['nullable', 'numeric', 'decimal:0,3', 'min:0', 'lte:maxPoints'],
            'categoryId' => ['nullable', Rule::exists(GradeCategory::class, 'id')->where('course_id', $courseId)->whereNull('deleted_at')],
        ])->validate();

        if (! $item instanceof GradeItem || ! is_numeric($column->maxPoints) || new Number($item->max_points)->compare($column->maxPoints) === 0) {
            return;
        }

        $this->refuseLocked($item);

        if (GradeEntry::query()->inColumns([$item->id])->where('override_points', '>', $column->maxPoints)->exists()) {
            throw ValidationException::withMessages(['maxPoints' => __('grades.error.override_above_max')]);
        }
    }

    private function refuseLocked(GradeItem $item): void
    {
        if ($item->locked_at !== null) {
            throw ValidationException::withMessages(['maxPoints' => __('grades.error.locked')]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function facts(GradeItem $item): array
    {
        return ['max_points' => $item->max_points, 'pass_points' => $item->pass_points, 'category_id' => $item->category_id];
    }
}
