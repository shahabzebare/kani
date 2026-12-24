<?php

declare(strict_types=1);

namespace Modules\Grades\Actions;

use Modules\Grades\Enums\Aggregation;
use Modules\Grades\Enums\GradeEventType;
use Modules\Grades\Enums\PartType;
use Modules\Grades\Models\GradeCategory;
use Modules\Grades\Models\GradeItem;
use Modules\Grades\Services\Authors;
use Modules\Grades\Services\ColumnRules;
use Modules\Grades\Services\Decimal;
use Modules\Grades\Services\Gradebooks;
use Modules\Grades\Services\GradeHistory;
use Modules\Grades\Services\OutlineReader;

/**
 * Saves the weights inside one category together.
 */
final readonly class SaveWeights
{
    public function __construct(
        private Gradebooks $gradebooks,
        private OutlineReader $outlines,
        private Authors $authors,
        private GradeHistory $history,
        private ColumnRules $rules,
    ) {}

    /**
     * @param  array<string, string>  $weights  keyed by "item12" or "category3"
     */
    public function handle(GradeCategory $category, array $weights, int $actorId): void
    {
        $courseId = $category->course_id;

        $this->gradebooks->edit($courseId, function () use ($courseId, $category, $weights, $actorId): void {
            $outline = $this->outlines->read($this->gradebooks->open($courseId));
            $this->rules->refuse($outline->categories[$category->id]->aggregation !== Aggregation::Weighted, 'weights', __('grades.error.not_weighted'));
            $author = $this->authors->of($courseId, $actorId);
            $children = $outline->children[$category->id] ?? [];

            foreach ($children as $child) {
                $isItem = $child instanceof GradeItem;
                $weight = $weights[($isItem ? PartType::Item : PartType::Category)->value.$child->id] ?? null;

                if ($weight === null || ($child->weight !== null && Decimal::of($weight)->compare($child->weight) === 0)) {
                    continue;
                }

                $old = $child->weight;
                $child->update(['weight' => $weight]);
                $own = $isItem ? [] : ['category_id' => $child->id];
                $this->history->write($author, $isItem ? GradeEventType::ItemChanged : GradeEventType::CategoryChanged, $courseId, $isItem ? $child->id : null,
                    old: [...$own, 'weight' => $old], new: [...$own, 'weight' => $child->weight]);
            }

            $this->rules->checkDrop($outline->categories[$category->id], $children);
        });
    }
}
