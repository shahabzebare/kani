<?php

declare(strict_types=1);

namespace Modules\Grades\Actions;

use Illuminate\Validation\ValidationException;
use Modules\Core\Enums\Locale;
use Modules\Grades\Data\CategoryFormData;
use Modules\Grades\Enums\Aggregation;
use Modules\Grades\Enums\GradeEventType;
use Modules\Grades\Enums\ReleaseState;
use Modules\Grades\Models\GradeCategory;
use Modules\Grades\Models\GradeItem;
use Modules\Grades\Services\Authors;
use Modules\Grades\Services\ColumnFacts;
use Modules\Grades\Services\ColumnRules;
use Modules\Grades\Services\Decimal;
use Modules\Grades\Services\GradebookOutline;
use Modules\Grades\Services\Gradebooks;
use Modules\Grades\Services\GradeHistory;
use Modules\Grades\Services\OutlineReader;
use Modules\Grades\Services\Placement;

/**
 * Adds a category, or changes one. The top category has no name, parent or weight of its own.
 */
final readonly class SaveCategory
{
    public function __construct(
        private Gradebooks $gradebooks,
        private OutlineReader $outlines,
        private Authors $authors,
        private GradeHistory $history,
        private Placement $placement,
        private ColumnRules $rules,
        private ColumnFacts $facts,
    ) {}

    public function handle(int $courseId, ?GradeCategory $category, CategoryFormData $form, int $actorId): GradeCategory
    {
        return $this->gradebooks->edit($courseId, function () use ($courseId, $category, $form, $actorId): GradeCategory {
            $outline = $this->outlines->read($this->gradebooks->open($courseId));
            $saved = $category instanceof GradeCategory
                ? GradeCategory::query()->inCourse($courseId)->findOrFail($category->id)
                : new GradeCategory(['course_id' => $courseId, 'release_state' => ReleaseState::Released]);
            $before = $saved->exists ? $this->facts->of($saved) : [];

            if (! $saved->is($outline->root)) {
                $this->place($outline, $saved, $form);
            }

            if ($saved->exists && $form->aggregation === Aggregation::Weighted && $saved->aggregation === Aggregation::Points) {
                $this->suggestWeights($outline, $saved);
            }

            $saved->fill(['aggregation' => $form->aggregation, 'drop_lowest' => $form->dropLowest]);
            $this->rules->checkDrop($saved, $outline->children[$saved->id ?? 0] ?? []);
            $saved->save();

            [$old, $new] = $this->facts->difference($before, $this->facts->of($saved));

            if ($new !== []) {
                $this->history->write($this->authors->of($courseId, $actorId), $before === [] ? GradeEventType::CategoryCreated : GradeEventType::CategoryChanged, $courseId,
                    old: $old === [] ? null : ['category_id' => $saved->id, ...$old], new: ['category_id' => $saved->id, ...$new]);
            }

            return $saved;
        });
    }

    private function place(GradebookOutline $outline, GradeCategory $category, CategoryFormData $form): void
    {
        $name = $form->name ?? throw ValidationException::withMessages(['name' => __('grades.error.name_missing')]);
        $parentId = $form->parentId ?? $outline->root->id;
        $this->rules->checkParent($outline, $category->exists ? $category : null, $parentId);
        $locale = app()->getLocale();

        if ($parentId !== $category->parent_id) {
            $category->fill(['parent_id' => $parentId, 'position' => $this->placement->next($parentId)]);
        }

        $category->fill([
            'name' => $category->exists && Locale::from($locale)->pick($category->name) === $name ? $category->name : [$locale => $name],
            'weight' => $form->weight,
        ]);
    }

    /**
     * A category that added up points starts with weights that give the same total, so that switching changes nothing
     * until the teacher does.
     */
    private function suggestWeights(GradebookOutline $outline, GradeCategory $category): void
    {
        $children = $outline->children[$category->id] ?? [];
        $points = $outline->weights[$category->id] ?? [];
        $sum = $outline->sum($category);

        if ($sum <= 0 || array_any($children, fn (GradeCategory|GradeItem $child): bool => $child->weight !== null)) {
            return;
        }

        foreach ($children as $index => $child) {
            $child->update(['weight' => Decimal::text(Decimal::divide($points[$index]->mul(100), $sum), 4)]);
        }
    }
}
