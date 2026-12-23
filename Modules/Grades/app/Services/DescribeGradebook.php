<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use BcMath\Number;
use Modules\Grades\Data\CategoryFactsData;
use Modules\Grades\Data\GradebookData;
use Modules\Grades\Data\ItemFactsData;
use Modules\Grades\Data\PartData;
use Modules\Grades\Enums\PartType;
use Modules\Grades\Enums\ReleaseState;
use Modules\Grades\Models\GradeCategory;
use Modules\Grades\Models\LetterBand;

final readonly class DescribeGradebook
{
    public function __construct(
        private CategoryTree $names,
        private CampusClock $clock,
    ) {}

    public function describe(GradebookOutline $outline): GradebookData
    {
        $gradebook = $outline->gradebook;

        return new GradebookData(
            maxPoints: Decimal::short($gradebook->max_points),
            passPercent: $gradebook->pass_percent === null ? null : Decimal::short($gradebook->pass_percent),
            displayDecimals: $gradebook->display_decimals,
            allowOverMax: $gradebook->allow_over_max,
            isUpdating: $gradebook->results_version < $gradebook->input_version && $gradebook->results_error === null,
            hasFailed: $gradebook->results_error !== null,
            updatedAt: $gradebook->results_computed_at,
            parts: $this->parts($outline, $outline->root, $outline->shares(), 0, true),
        );
    }

    /**
     * The letters of the university, the highest first.
     *
     * @return list<array{label: string, from: string, isPass: bool}>
     */
    public function letters(GradebookOutline $outline): array
    {
        return array_values($outline->scheme->bands->map(fn (LetterBand $band): array => [
            'label' => $this->names->pick($band->label),
            'from' => Decimal::short($band->min_percent),
            'isPass' => $band->is_pass,
        ])->all());
    }

    /**
     * @param  array{items: array<int, Number>, categories: array<int, Number>}  $shares
     * @return list<PartData>
     */
    private function parts(GradebookOutline $outline, GradeCategory $category, array $shares, int $depth, bool $isShown): array
    {
        $isShown = $isShown && $category->release_state === ReleaseState::Released;
        $parts = [new PartData(
            type: PartType::Category,
            id: $category->id,
            parentId: $category->parent_id,
            depth: $depth,
            title: $this->names->name($category),
            weight: $category->weight === null ? null : Decimal::short($category->weight),
            share: $this->percent($outline, $shares['categories'][$category->id]),
            releaseState: $category->release_state,
            releaseAt: $category->release_at,
            isShown: $isShown,
            category: new CategoryFactsData(
                aggregation: $category->aggregation,
                dropLowest: $category->drop_lowest,
                dropsLowest: isset($outline->drops[$category->id]),
                sum: Decimal::short(Decimal::text($outline->sum($category), 4)),
            ),
        )];

        foreach ($outline->children[$category->id] ?? [] as $child) {
            if ($child instanceof GradeCategory) {
                array_push($parts, ...$this->parts($outline, $child, $shares, $depth + 1, $isShown));

                continue;
            }

            $parts[] = new PartData(
                type: PartType::Item,
                id: $child->id,
                parentId: $category->id,
                depth: $depth + 1,
                title: $outline->titles[$child->id],
                weight: $child->weight === null ? null : Decimal::short($child->weight),
                share: $this->percent($outline, $shares['items'][$child->id]),
                releaseState: $child->release_state,
                releaseAt: $child->release_at,
                isShown: isset($outline->shown[$child->id]),
                item: new ItemFactsData(
                    maxPoints: Decimal::short($child->max_points),
                    passPoints: $child->pass_points === null ? null : Decimal::short($child->pass_points),
                    code: $child->code,
                    isManual: $child->content_item_id === null,
                    isExtraCredit: $child->is_extra_credit,
                    countsTowardsTotal: $child->counts_towards_total,
                    isLocked: $child->locked_at !== null,
                    lockAt: $this->clock->write($child->lock_at),
                ),
            );
        }

        return $parts;
    }

    private function percent(GradebookOutline $outline, Number $share): string
    {
        return Decimal::short(Decimal::text(Decimal::divide($share->mul(100), Decimal::of($outline->gradebook->max_points)), 2));
    }
}
