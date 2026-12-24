<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Modules\Users\Data\ActivationRunData;
use Modules\Users\Data\ActivationSheetData;
use Modules\Users\Models\ActivationPerson;
use Modules\Users\Models\ActivationRun;
use Modules\Users\Models\ActivationSheet;

/**
 * Activation runs as the administration pages show them.
 */
final readonly class PresentActivations
{
    public function __construct(
        private FormatUserName $formatName,
        private OrgUnitNames $unitNames,
    ) {}

    /**
     * Load "creator" before.
     *
     * @param  list<ActivationRun>  $runs
     * @return list<ActivationRunData>
     */
    public function runs(array $runs): array
    {
        $progress = ActivationPerson::query()->progress('run_id', array_map(fn (ActivationRun $run): int => $run->id, $runs));

        return array_map(fn (ActivationRun $run): ActivationRunData => new ActivationRunData(
            url: route('admin.activations.show', $run->id),
            name: $run->group_name ?? $this->unitNames->of($run->org_unit_id),
            audience: $run->audience,
            people: $progress[$run->id]['people'],
            activated: $progress[$run->id]['activated'],
            days: $run->valid_days,
            createdBy: $run->creator === null ? null : $this->formatName->full($run->creator),
            createdAt: $run->created_at->toIso8601String(),
        ), $runs);
    }

    /**
     * Load "sheets" before.
     *
     * @return list<ActivationSheetData>
     */
    public function sheets(ActivationRun $run): array
    {
        $sheets = array_values($run->sheets->all());
        $progress = ActivationPerson::query()->progress('sheet_id', array_map(fn (ActivationSheet $sheet): int => $sheet->id, $sheets));

        return array_map(fn (ActivationSheet $sheet): ActivationSheetData => new ActivationSheetData(
            number: $sheet->number,
            unit: $this->unitNames->of($sheet->org_unit_id),
            people: $progress[$sheet->id]['people'],
            activated: $progress[$sheet->id]['activated'],
            prints: $sheet->prints,
            printedAt: $sheet->printed_at?->toIso8601String(),
            printUrl: route('admin.activations.print', $sheet->id),
        ), $sheets);
    }
}
