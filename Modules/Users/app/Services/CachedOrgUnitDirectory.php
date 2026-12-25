<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Modules\Users\Contracts\OrgUnitDirectory;
use Modules\Users\Data\OrgUnitSummaryData;
use Modules\Users\Data\Reach;
use Modules\Users\Enums\OrgUnitType;

/**
 * @phpstan-import-type Unit from OrgTree
 */
final readonly class CachedOrgUnitDirectory implements OrgUnitDirectory
{
    public function __construct(
        private OrgTree $tree,
        private LocalisedName $localisedName,
    ) {}

    public function findMany(array $ids): array
    {
        return array_map($this->summary(...), array_intersect_key($this->tree->units(), array_flip($ids)));
    }

    public function options(Reach $reach): array
    {
        $units = array_filter($this->tree->units(), fn (array $unit): bool => $unit['active'] && $reach->includes($unit['id']));

        return array_values(array_map($this->summary(...), $units));
    }

    public function withDescendants(int $id): array
    {
        return $this->tree->withDescendants([$id]);
    }

    public function hidden(): array
    {
        return array_keys(array_filter($this->tree->units(), fn (array $unit): bool => ! $unit['visible']));
    }

    /**
     * @param  Unit  $unit
     */
    private function summary(array $unit): OrgUnitSummaryData
    {
        return new OrgUnitSummaryData(
            id: $unit['id'],
            parentId: $unit['parent'],
            type: OrgUnitType::from($unit['type']),
            code: $unit['code'],
            name: $this->localisedName->pick($unit['name']),
            depth: count($unit['path']) - 1,
            isActive: $unit['active'],
            isVisible: $unit['visible'],
        );
    }
}
