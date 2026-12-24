<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Modules\Grades\Data\ReportData;
use Modules\Grades\Data\ReportItemData;
use Modules\Grades\Data\ReportSectionData;
use Modules\Grades\Enums\Audience;
use Modules\Grades\Enums\CellFlag;
use Modules\Grades\Enums\PartStatus;
use Modules\Grades\Models\GradeCategory;
use Modules\Grades\Models\GradeEntry;
use Modules\Grades\Models\GradeItem;
use Modules\Grades\Models\GradeResult;

/**
 * One student's grades. A student gets only what is released to them: hidden columns leave no trace but their number.
 */
final readonly class GradeReport
{
    public function __construct(
        private GradebookRows $rows,
        private GradebookCalculator $calculator,
        private EffectiveMark $effective,
        private CategoryTree $names,
        private Percent $percent,
    ) {}

    public function of(GradebookOutline $outline, int $userId, Audience $audience): ReportData
    {
        $gradebook = $outline->gradebook;
        $entries = [];
        $results = [];
        $lines = [];

        foreach (GradeEntry::query()->inColumns(array_keys($outline->items))->ofStudents([$userId])->get() as $entry) {
            $entries[$entry->grade_item_id] = $entry;
        }

        foreach (GradeResult::query()->totals($gradebook->course_id, [$userId], $audience)->get() as $result) {
            $results[$result->category_id] = $result;

            foreach ($result->breakdown as $part) {
                $lines[$part['type'].$part['id']] = $part;
            }
        }

        $total = $results[$outline->root->id] ?? null;
        $seesAll = $audience === Audience::Staff || $this->seesAll($outline, $entries);
        $isComplete = $seesAll && $total instanceof GradeResult && $total->counted_items === $total->total_items;

        return new ReportData(
            maxPoints: Decimal::short($gradebook->max_points),
            displayDecimals: $gradebook->display_decimals,
            isUpdating: $gradebook->results_version < $gradebook->input_version,
            running: $this->percent->of($total?->running_fraction),
            final: $seesAll ? $this->percent->of($total?->final_fraction) : null,
            official: $isComplete && $total->official_percent !== null ? Decimal::short($total->official_percent) : null,
            letter: $isComplete ? $this->percent->letter($outline, $total) : null,
            isPass: $isComplete ? $total->is_pass : null,
            counted: $total->counted_items ?? 0,
            total: $total->total_items ?? 0,
            sections: $this->sections($outline, $outline->root, 0, $audience, $entries, $results, $lines),
        );
    }

    /**
     * @param  array<int, GradeEntry>  $entries
     */
    private function seesAll(GradebookOutline $outline, array $entries): bool
    {
        return $this->calculator->isFullyVisible($outline, array_map(fn (GradeEntry $entry): CountedMark => new CountedMark(
            fraction: null,
            isExcluded: $entry->is_excluded,
            isWithheld: $entry->is_withheld,
            isReleased: $this->effective->isReleased($entry, $outline->items[$entry->grade_item_id]),
        ), $entries));
    }

    /**
     * @param  array<int, GradeEntry>  $entries
     * @param  array<int, GradeResult>  $results
     * @param  array<string, array{type: string, id: int, status: string, share: string|null, points: string|null}>  $lines
     * @return list<ReportSectionData>
     */
    private function sections(GradebookOutline $outline, GradeCategory $category, int $depth, Audience $audience, array $entries, array $results, array $lines): array
    {
        $items = [];
        $inside = [];
        foreach ($outline->children[$category->id] ?? [] as $child) {
            if ($child instanceof GradeCategory) {
                array_push($inside, ...$this->sections($outline, $child, $depth + 1, $audience, $entries, $results, $lines));
            } elseif ($audience === Audience::Staff || $this->isShown($outline, $child, $entries[$child->id] ?? null)) {
                $items[] = $this->item($outline, $child, $entries[$child->id] ?? null, $audience, $lines["item{$child->id}"] ?? null);
            }
        }

        // An empty category would only raise questions.
        if ($items === [] && ($inside === [] || $depth === 0)) {
            return $inside;
        }

        return [new ReportSectionData(
            id: $category->id,
            title: $depth === 0 ? null : $this->names->name($category),
            depth: max(1, $depth),
            share: $depth === 0 ? null : $this->share($outline, $category),
            percent: $depth === 0 ? null : $this->percent->of(($results[$category->id] ?? null)?->running_fraction),
            items: $items,
        ), ...$inside];
    }

    private function isShown(GradebookOutline $outline, GradeItem $item, ?GradeEntry $entry): bool
    {
        return isset($outline->shown[$item->id]) && $entry?->is_withheld !== true;
    }

    /**
     * @param  array{type: string, id: int, status: string, share: string|null, points: string|null}|null  $line
     */
    private function item(GradebookOutline $outline, GradeItem $item, ?GradeEntry $entry, Audience $audience, ?array $line): ReportItemData
    {
        $isStaff = $audience === Audience::Staff;
        // A mark that the activity hasn't shown yet looks like no mark at all.
        $visible = $entry instanceof GradeEntry && ($isStaff || $this->effective->isReleased($entry, $item)) ? $entry : null;
        $cell = $visible instanceof GradeEntry ? $this->rows->cell($item, $visible, ($line['status'] ?? null) === PartStatus::Dropped->value) : null;
        // Students don't need to know how a mark came about.
        $hidden = $isStaff ? [] : [CellFlag::Override, CellFlag::ActivityChanged, CellFlag::Provisional, CellFlag::Feedback];

        return new ReportItemData(
            id: $item->id,
            title: $outline->titles[$item->id],
            maxPoints: Decimal::short($item->max_points),
            points: $cell?->points,
            flags: array_values(array_filter($cell->flags ?? [], fn (CellFlag $flag): bool => ! in_array($flag, $hidden, true))),
            isExtraCredit: $item->is_extra_credit,
            countsTowardsTotal: $item->counts_towards_total,
            contribution: ($line['points'] ?? null) === null || $cell?->points === null ? null : Decimal::short(Decimal::text(Decimal::of($line['points']), 2)),
            feedback: $visible?->feedback,
            reason: $visible?->is_excluded === true && ($isStaff || $visible->exclusion_reason_visible) ? $visible->excluded_reason : null,
            releasedAt: $cell?->points === null ? null : ($visible->activity_released_at ?? $item->release_at),
            isShown: $this->isShown($outline, $item, $entry),
        );
    }

    private function share(GradebookOutline $outline, GradeCategory $category): string
    {
        return Decimal::short(Decimal::text(Decimal::divide($outline->shares()['categories'][$category->id]->mul(100), Decimal::of($outline->gradebook->max_points)), 2));
    }
}
