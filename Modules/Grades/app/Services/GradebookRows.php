<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Modules\Grades\Data\CellData;
use Modules\Grades\Data\GradebookRowData;
use Modules\Grades\Enums\ActivityMarkStatus;
use Modules\Grades\Enums\Audience;
use Modules\Grades\Enums\CellFlag;
use Modules\Grades\Enums\PartStatus;
use Modules\Grades\Models\GradeEntry;
use Modules\Grades\Models\GradeItem;
use Modules\Grades\Models\GradeResult;
use Modules\Users\Data\UserSummaryData;

/**
 * Builds the rows of the gradebook for some students with two queries.
 */
final readonly class GradebookRows
{
    public function __construct(
        private EffectiveMark $effective,
        private Percent $percent,
    ) {}

    /**
     * @param  list<UserSummaryData>  $people
     * @param  bool  $isIdentified  whether the reader may see student numbers
     * @return list<GradebookRowData>
     */
    public function of(GradebookOutline $outline, array $people, bool $isIdentified): array
    {
        $ids = array_map(fn (UserSummaryData $person): int => $person->id, $people);
        $entries = [];
        $results = [];

        foreach (GradeEntry::query()->inColumns(array_keys($outline->items))->ofStudents($ids)->get() as $entry) {
            $entries[$entry->user_id][] = $entry;
        }

        foreach (GradeResult::query()->totals($outline->gradebook->course_id, $ids, Audience::Staff)->get() as $result) {
            $results[$result->user_id][$result->category_id] = $result;
        }

        return array_map(fn (UserSummaryData $person): GradebookRowData => $this->row($outline, $person, $entries[$person->id] ?? [], $results[$person->id] ?? [], $isIdentified), $people);
    }

    public function cell(GradeItem $item, GradeEntry $entry, bool $isDropped): CellData
    {
        $points = $this->effective->points($entry, $item->locked_at !== null);
        $flags = [
            [CellFlag::Override, $entry->override_points !== null],
            [CellFlag::ActivityChanged, $entry->override_points !== null && $entry->activity_points !== $entry->activity_points_at_override],
            [CellFlag::Excluded, $entry->is_excluded],
            [CellFlag::Absent, $entry->mark_flag !== null],
            [CellFlag::Withheld, $entry->is_withheld],
            [CellFlag::Dropped, $isDropped],
            [CellFlag::BelowPass, $points !== null && $item->pass_points !== null && Decimal::of($points) < Decimal::of($item->pass_points)],
            [CellFlag::Provisional, $entry->activity_points !== null && $entry->override_points === null && $entry->activity_status !== ActivityMarkStatus::Final],
            [CellFlag::Feedback, $entry->feedback !== null],
        ];

        return new CellData(
            points: $points === null ? null : Decimal::short($points),
            version: $entry->version,
            flags: array_column(array_filter($flags, fn (array $flag): bool => $flag[1]), 0),
        );
    }

    /**
     * @param  list<GradeEntry>  $entries
     * @param  array<int, GradeResult>  $results  keyed by category id
     */
    private function row(GradebookOutline $outline, UserSummaryData $person, array $entries, array $results, bool $isIdentified): GradebookRowData
    {
        $dropped = [];

        foreach ($results as $result) {
            foreach ($result->breakdown as $part) {
                if ($part['status'] === PartStatus::Dropped->value) {
                    $dropped[$part['id']] = true;
                }
            }
        }

        $cells = [];

        foreach ($entries as $entry) {
            $cells[$entry->grade_item_id] = $this->cell($outline->items[$entry->grade_item_id], $entry, isset($dropped[$entry->grade_item_id]));
        }

        $total = $results[$outline->root->id] ?? null;

        return new GradebookRowData(
            id: $person->id,
            name: $person->name,
            initials: $person->initials,
            studentNumber: $isIdentified ? $person->studentNumber : null,
            cells: $cells,
            categories: array_map(fn (GradeResult $result): ?string => $this->percent->of($result->running_fraction), $results),
            running: $this->percent->of($total?->running_fraction),
            official: $total?->official_percent === null ? null : Decimal::short($total->official_percent),
            letter: $this->percent->letter($outline, $total),
            isPass: $total?->is_pass,
        );
    }
}
