<?php

declare(strict_types=1);

namespace Modules\Grades\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Core\Enums\Locale;
use Modules\Grades\Data\ColumnFormData;
use Modules\Grades\Enums\GradeEventType;
use Modules\Grades\Enums\MaxChange;
use Modules\Grades\Enums\ReleaseState;
use Modules\Grades\Models\GradeCategory;
use Modules\Grades\Models\GradeEntry;
use Modules\Grades\Models\GradeItem;
use Modules\Grades\Services\Author;
use Modules\Grades\Services\Authors;
use Modules\Grades\Services\CampusClock;
use Modules\Grades\Services\ColumnFacts;
use Modules\Grades\Services\ColumnRules;
use Modules\Grades\Services\Decimal;
use Modules\Grades\Services\Gradebooks;
use Modules\Grades\Services\GradeHistory;
use Modules\Grades\Services\Placement;

/**
 * Adds a column made by hand, or changes any column. An activity keeps its own name, maximum and pass mark.
 */
final readonly class SaveColumn
{
    private const string RESCALE = <<<'SQL'
        WITH old AS (
            SELECT user_id, manual_points FROM grade_entries WHERE grade_item_id = ? AND manual_points IS NOT NULL ORDER BY user_id FOR UPDATE
        ), changed AS (
            UPDATE grade_entries entry
            SET manual_points = round(old.manual_points * ?::numeric / ?::numeric, 3), out_of = ?::numeric, version = entry.version + 1, updated_by = ?, updated_at = now()
            FROM old WHERE entry.grade_item_id = ? AND entry.user_id = old.user_id
            RETURNING entry.user_id, entry.manual_points AS new_points, old.manual_points AS old_points
        )
        INSERT INTO grade_events (course_id, grade_item_id, user_id, actor_id, actor_role, request_id, source, event_type, old_value, new_value, reason)
        SELECT ?, ?, user_id, ?, ?, ?, ?, 'max_rescaled', jsonb_build_object('points', old_points, 'max_points', ?::numeric), jsonb_build_object('points', new_points, 'max_points', ?::numeric), ?
        FROM changed ORDER BY user_id
        SQL;

    public function __construct(
        private Gradebooks $gradebooks,
        private Authors $authors,
        private GradeHistory $history,
        private Placement $placement,
        private ColumnRules $rules,
        private ColumnFacts $facts,
        private CampusClock $clock,
    ) {}

    public function handle(int $courseId, ?GradeItem $column, ColumnFormData $form, int $actorId): GradeItem
    {
        return $this->gradebooks->edit($courseId, function () use ($courseId, $column, $form, $actorId): GradeItem {
            $item = $column instanceof GradeItem
                ? GradeItem::query()->notDeleted()->lock('for no key update')->findOrFail($column->id)
                : new GradeItem(['course_id' => $courseId, 'release_state' => ReleaseState::Hidden]);
            $category = GradeCategory::query()->inCourse($courseId)->find($form->categoryId);

            if (! $category instanceof GradeCategory) {
                throw ValidationException::withMessages(['categoryId' => __('grades.error.no_such_category')]);
            }

            $this->rules->checkCode($courseId, $column, $form->code);
            $this->rules->checkExtraCredit($category, $form->isExtraCredit);

            $author = $this->authors->of($courseId, $actorId);
            $before = $item->exists ? $this->facts->of($item) : [];

            if ($item->content_item_id === null) {
                $this->fillOwn($item, $form, $author);
            }

            if ($category->id !== $item->category_id) {
                $item->fill(['category_id' => $category->id, 'position' => $this->placement->next($category->id)]);
            }

            $item->fill([
                'weight' => $form->weight,
                'code' => $form->code,
                'is_extra_credit' => $form->isExtraCredit,
                'counts_towards_total' => $form->countsTowardsTotal,
                'lock_at' => $this->clock->read($form->lockAt),
            ])->save();

            [$old, $new] = $this->facts->difference($before, $this->facts->of($item));

            if ($new !== []) {
                $this->history->write($author, $before === [] ? GradeEventType::ItemCreated : GradeEventType::ItemChanged, $courseId, $item->id, old: $old === [] ? null : $old, new: $new);
            }

            return $item;
        });
    }

    /**
     * The name, maximum and pass mark of a column made by hand.
     */
    private function fillOwn(GradeItem $item, ColumnFormData $form, Author $author): void
    {
        $name = $form->name ?? throw ValidationException::withMessages(['name' => __('grades.error.name_missing')]);
        $max = $form->maxPoints ?? throw ValidationException::withMessages(['maxPoints' => __('grades.error.max_missing')]);

        if ($item->exists && Decimal::of($max)->compare($item->max_points) !== 0) {
            $this->changeMax($item, $max, $form, $author);
        }

        $locale = app()->getLocale();
        $item->fill([
            // One name for everyone: a new name replaces the ones in other languages, which would say something else.
            'name' => $item->exists && Locale::from($locale)->pick($item->name ?? []) === $name ? $item->name : [$locale => $name],
            'max_points' => $max,
            'pass_points' => $form->passPoints,
        ]);
    }

    private function changeMax(GradeItem $item, string $max, ColumnFormData $form, Author $author): void
    {
        $this->rules->refuse($item->locked_at !== null, 'maxPoints', __('grades.error.column_locked'));

        $marks = GradeEntry::query()->inColumns([$item->id])->whereNotNull('manual_points');

        if (! $marks->clone()->exists()) {
            return;
        }

        if ($form->maxChange === MaxChange::Rescale) {
            DB::statement(self::RESCALE, [
                $item->id, $max, $item->max_points, $max, $author->userId, $item->id,
                $item->course_id, $item->id, $author->userId, $author->role, $author->requestId, $author->source, $item->max_points, $max, $form->reason,
            ]);

            return;
        }

        $this->rules->refuse(! $form->maxChange instanceof MaxChange, 'maxChange', __('grades.error.choose_max_change'));
        $higher = $marks->where('manual_points', '>', $max)->count();
        $this->rules->refuse($higher > 0, 'maxPoints', __('grades.error.marks_above_max', ['count' => (string) $higher]));
    }
}
