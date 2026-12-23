<?php

declare(strict_types=1);

namespace Modules\Users\Services;

/**
 * The names of units in the reader's language, for lists of people.
 */
final readonly class OrgUnitNames
{
    public function __construct(
        private OrgTree $tree,
        private LocalisedName $localisedName,
    ) {}

    public function of(?int $unitId): ?string
    {
        $unit = $unitId === null ? null : ($this->tree->units()[$unitId] ?? null);

        return $unit === null ? null : $this->localisedName->pick($unit['name']);
    }
}
