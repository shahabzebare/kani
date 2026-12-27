<?php

declare(strict_types=1);

namespace Modules\Reports\Services;

use Modules\Reports\Data\ReportLinkData;
use Modules\Reports\Data\UnitFilterData;
use Modules\Reports\Enums\ReportKind;
use Modules\Reports\ReadModels\Terms;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Contracts\OrgUnitDirectory;
use Modules\Users\Data\OrgUnitSummaryData;
use Modules\Users\Data\Reach;
use Modules\Users\Enums\Ability;

/**
 * The reports about many courses, for people with a staff role. A person with a role on a unit gets that unit and what
 * is under it.
 */
final readonly class UnitReports
{
    public function __construct(
        private CurrentUser $user,
        private OrgUnitDirectory $orgUnits,
        private Terms $terms,
    ) {}

    /**
     * The part of the university that a report covers. Answers with 403 without the report, and 404 for a unit outside
     * the person's reach.
     */
    public function scope(ReportKind $kind, ?int $unitId): Reach
    {
        $reach = $this->reach($kind);
        abort_if($reach->isNowhere(), 403);

        if ($unitId === null) {
            return $reach;
        }

        $units = array_values(array_filter($this->orgUnits->withDescendants($unitId), $reach->includes(...)));
        abort_unless(in_array($unitId, $units, true) && $this->orgUnits->findMany([$unitId]) !== [], 404);

        return new Reach(false, $units);
    }

    public function scopeToExport(ReportKind $kind, ?int $unitId): Reach
    {
        $scope = $this->scope($kind, $unitId);
        $allowed = $this->both($scope, $this->user->reach($kind->exportNeeds()));
        // All of it or nothing: a file with only some of the courses on the screen would mislead.
        abort_unless($allowed->everywhere === $scope->everywhere && count($allowed->orgUnitIds) === count($scope->orgUnitIds), 403);

        return $scope;
    }

    /**
     * @return list<ReportLinkData>
     */
    public function links(): array
    {
        $links = [];

        foreach (ReportKind::cases() as $kind) {
            if (! $this->reach($kind)->isNowhere()) {
                $links[] = new ReportLinkData($kind, route("admin.reports.{$kind->value}", absolute: false));
            }
        }

        return $links;
    }

    public function termId(UnitFilterData $filter): int
    {
        return $filter->term ?? $this->terms->presentId();
    }

    /**
     * What every report page over many courses gets.
     *
     * @return array<string, mixed>
     */
    public function frame(ReportKind $kind, UnitFilterData $filter): array
    {
        return [
            'reports' => $this->links(),
            'units' => $this->orgUnits->options($this->reach($kind)),
            'unit' => $filter->unit,
        ];
    }

    /**
     * For the file: the unit it is about, in words.
     */
    public function place(ReportKind $kind, ?int $unitId): string
    {
        $units = $unitId === null ? $this->orgUnits->options($this->reach($kind)) : $this->orgUnits->findMany([$unitId]);
        // Without a choice it is all that the person looks after: the units with nobody above them in the list.
        $ids = array_map(fn (OrgUnitSummaryData $unit): int => $unit->id, $units);
        $top = array_filter($units, fn (OrgUnitSummaryData $unit): bool => ! in_array($unit->parentId, $ids, true));

        return implode(', ', array_map(fn (OrgUnitSummaryData $unit): string => $unit->name, $top));
    }

    private function reach(ReportKind $kind): Reach
    {
        return array_reduce(
            $kind->needs(),
            fn (Reach $reach, Ability $ability): Reach => $this->both($reach, $this->user->reach($ability)),
            $this->user->reach(Ability::ViewReports),
        );
    }

    private function both(Reach $first, Reach $second): Reach
    {
        return match (true) {
            $first->everywhere => $second,
            $second->everywhere => $first,
            default => new Reach(false, array_values(array_intersect($first->orgUnitIds, $second->orgUnitIds))),
        };
    }
}
