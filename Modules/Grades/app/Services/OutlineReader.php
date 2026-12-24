<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use BcMath\Number;
use Modules\Core\Enums\Locale;
use Modules\Courses\Contracts\CourseContents;
use Modules\Grades\Enums\Aggregation;
use Modules\Grades\Models\Gradebook;
use Modules\Grades\Models\GradeCategory;
use Modules\Grades\Models\GradeItem;
use Modules\Grades\Models\LetterScheme;

/**
 * Reads the structure of a gradebook in six queries, however large it is.
 */
final readonly class OutlineReader
{
    public function __construct(
        private CourseContents $contents,
        private ColumnVisibility $visibility,
    ) {}

    public function read(Gradebook $gradebook): GradebookOutline
    {
        $categories = GradeCategory::query()->inCourse($gradebook->course_id)->get()->keyBy('id');
        $root = $categories->firstOrFail('parent_id', null);
        $items = GradeItem::query()->inCourse($gradebook->course_id)->get()->keyBy('id');
        $activities = $this->contents->findMany(array_values(array_filter($items->pluck('content_item_id')->all(), is_int(...))));
        $locale = Locale::from(app()->getLocale());
        $children = [];
        $uncounted = [];
        $extra = [];
        $titles = [];
        $shown = [];

        foreach ($items as $item) {
            $title = $item->content_item_id === null
                ? $locale->pick($item->name ?? [])
                : ($activities[$item->content_item_id] ?? null)?->title;

            // An activity in the recycle bin leaves the gradebook until it comes back.
            if ($title === null) {
                $items->forget($item->id);

                continue;
            }

            $titles[$item->id] = $title;
            $children[$item->category_id][] = $item;

            if (! $item->counts_towards_total) {
                $uncounted[$item->id] = true;
            }

            if ($item->is_extra_credit) {
                $extra[$item->id] = true;
            }

            if ($this->visibility->isReleased($item, $categories)) {
                $shown[$item->id] = true;
            }
        }

        foreach ($categories as $category) {
            if ($category->parent_id !== null) {
                $children[$category->parent_id][] = $category;
            }
        }

        foreach ($children as &$siblings) {
            usort($siblings, fn (GradeCategory|GradeItem $first, GradeCategory|GradeItem $second): int => [$first->position, $first::class, $first->id] <=> [$second->position, $second::class, $second->id]);
        }

        unset($siblings);
        $weights = [];
        $drops = [];
        $this->weigh($root, $children, $weights);

        foreach ($categories as $category) {
            if ($category->drop_lowest > 0 && $this->canDrop($category, $children[$category->id] ?? [])) {
                $drops[$category->id] = $category->drop_lowest;
            }
        }

        return new GradebookOutline(
            gradebook: $gradebook,
            root: $root,
            scheme: LetterScheme::query()->pick($gradebook->letter_scheme_id)->with('bands')->firstOrFail(),
            categories: $this->keyed($categories->all()),
            items: $this->keyed($items->all()),
            children: $children,
            titles: $titles,
            shown: $shown,
            weights: $weights,
            uncounted: $uncounted,
            extra: $extra,
            drops: $drops,
        );
    }

    /**
     * Whether the lowest marks of a category can be left out: that is only fair between columns that weigh the same.
     *
     * @param  list<GradeCategory|GradeItem>  $children
     */
    public function canDrop(GradeCategory $category, array $children): bool
    {
        $weights = [];

        foreach ($children as $child) {
            if (! $child instanceof GradeItem || $child->is_extra_credit) {
                return false;
            }

            $weights["{$child->max_points}/".($category->aggregation === Aggregation::Weighted ? $child->weight : '')] = true;
        }

        return count($weights) === 1;
    }

    /**
     * @param  array<int, list<GradeCategory|GradeItem>>  $children
     * @param  array<int, list<Number>>  $weights
     * @return Number the points the category adds up to
     */
    private function weigh(GradeCategory $category, array $children, array &$weights): Number
    {
        $size = new Number(0);
        $own = [];

        foreach ($children[$category->id] ?? [] as $child) {
            $points = $child instanceof GradeItem ? Decimal::of($child->max_points) : $this->weigh($child, $children, $weights);
            $own[] = $category->aggregation === Aggregation::Weighted ? Decimal::of($child->weight ?? '0') : $points;

            if (! $child instanceof GradeItem || ($child->counts_towards_total && ! $child->is_extra_credit)) {
                $size = $size->add($points);
            }
        }

        $weights[$category->id] = $own;

        return $size;
    }

    /**
     * @template TModel of GradeCategory|GradeItem
     *
     * @param  array<TModel>  $models
     * @return array<int, TModel>
     */
    private function keyed(array $models): array
    {
        $keyed = [];

        foreach ($models as $model) {
            $keyed[$model->id] = $model;
        }

        return $keyed;
    }
}
