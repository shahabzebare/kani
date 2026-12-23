<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use BcMath\Number;
use Modules\Grades\Models\Gradebook;
use Modules\Grades\Models\GradeCategory;
use Modules\Grades\Models\GradeItem;
use Modules\Grades\Models\LetterBand;
use Modules\Grades\Models\LetterScheme;

/**
 * The structure of one gradebook, read once and then used for any number of students.
 */
final readonly class GradebookOutline
{
    /**
     * @param  array<int, GradeCategory>  $categories  keyed by id
     * @param  array<int, GradeItem>  $items  keyed by id, without columns of activities in the recycle bin
     * @param  array<int, list<GradeCategory|GradeItem>>  $children  in order, keyed by category id
     * @param  array<int, string>  $titles  the name of every column, keyed by id
     * @param  array<int, true>  $shown  the columns students may see
     * @param  array<int, list<Number>>  $weights  what every child weighs beside its neighbours: its weight, or its points where points are added up. In the order of $children
     * @param  array<int, true>  $uncounted  the columns outside every total
     * @param  array<int, true>  $extra  the columns that add points without raising the maximum
     * @param  array<int, int>  $drops  how many of the lowest marks each category leaves out, without those that leave out none
     */
    public function __construct(
        public Gradebook $gradebook,
        public GradeCategory $root,
        public LetterScheme $scheme,
        public array $categories,
        public array $items,
        public array $children,
        public array $titles,
        public array $shown,
        public array $weights,
        public array $uncounted,
        public array $extra,
        public array $drops,
    ) {}

    /**
     * How much of the course total each part is worth when every column counts, in course points.
     *
     * @return array{items: array<int, Number>, categories: array<int, Number>}
     */
    public function shares(): array
    {
        $shares = ['items' => [], 'categories' => [$this->root->id => Decimal::of($this->gradebook->max_points)]];
        $this->share($this->root, $shares);

        return $shares;
    }

    /**
     * What the parts of a category that count weigh together.
     */
    public function sum(GradeCategory $category): Number
    {
        $sum = new Number(0);

        foreach ($this->children[$category->id] ?? [] as $index => $child) {
            if (! $child instanceof GradeItem || (! $child->is_extra_credit && $child->counts_towards_total)) {
                $sum = $sum->add($this->weights[$category->id][$index]);
            }
        }

        return $sum;
    }

    public function band(?int $id): ?LetterBand
    {
        return $this->scheme->bands->firstWhere('id', $id);
    }

    /**
     * @param  array{items: array<int, Number>, categories: array<int, Number>}  $shares
     */
    private function share(GradeCategory $category, array &$shares): void
    {
        $children = $this->children[$category->id] ?? [];
        $sum = $this->sum($category);

        foreach ($children as $index => $child) {
            $counts = $sum > 0 && (! $child instanceof GradeItem || $child->counts_towards_total);
            $share = $counts ? Decimal::divide($shares['categories'][$category->id]->mul($this->weights[$category->id][$index]), $sum) : new Number(0);

            if ($child instanceof GradeItem) {
                $shares['items'][$child->id] = $share;
            } else {
                $shares['categories'][$child->id] = $share;
                $this->share($child, $shares);
            }
        }
    }
}
