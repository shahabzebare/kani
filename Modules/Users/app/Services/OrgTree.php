<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Illuminate\Container\Attributes\Scoped;
use Modules\Core\Contracts\VersionedCache;
use Modules\Users\Enums\OrgUnitStatus;
use Modules\Users\Models\OrgUnit;

/**
 * Every organisation unit, in tree order. A university has a few hundred at most, so they are cached as one entry.
 *
 * @phpstan-type Unit array{id: int, parent: int|null, type: string, code: string, name: array<string, string>, path: list<int>, visible: bool, active: bool}
 */
#[Scoped]
final class OrgTree
{
    private const string KEY = 'users:org-tree';

    /**
     * @var array<int, Unit>|null
     */
    private ?array $units = null;

    public function __construct(private readonly VersionedCache $cache) {}

    /**
     * @return array<int, Unit> keyed by unit id, each parent before its children
     */
    public function units(): array
    {
        return $this->units ??= $this->cache->remember(self::KEY, $this->query(...));
    }

    public function forget(): void
    {
        $this->units = null;
        $this->cache->forget(self::KEY);
    }

    /**
     * Whether $id is $ancestorId or somewhere under it.
     */
    public function isWithin(int $id, int $ancestorId): bool
    {
        return in_array($ancestorId, $this->units()[$id]['path'] ?? [], true);
    }

    /**
     * @param  list<int>  $ids
     * @return list<int> these units and everything under them
     */
    public function withDescendants(array $ids): array
    {
        return array_keys(array_filter(
            $this->units(),
            fn (array $unit): bool => array_intersect($unit['path'], $ids) !== [],
        ));
    }

    /**
     * @return array<int, Unit>
     */
    private function query(): array
    {
        $children = [];

        foreach (OrgUnit::query()->orderBy('sort_order')->orderBy('id')->get() as $unit) {
            $children[$unit->parent_id ?? 0][] = $unit;
        }

        return $this->flatten($children, 0, true);
    }

    /**
     * @param  array<int, non-empty-list<OrgUnit>>  $children  units by parent id
     * @return array<int, Unit>
     */
    private function flatten(array $children, int $parentId, bool $visible): array
    {
        $units = [];

        foreach ($children[$parentId] ?? [] as $unit) {
            $shown = $visible && $unit->is_visible;

            $units[$unit->id] = [
                'id' => $unit->id,
                'parent' => $unit->parent_id,
                'type' => $unit->type->value,
                'code' => $unit->code,
                'name' => $unit->name,
                'path' => array_map(intval(...), explode('.', $unit->path)),
                'visible' => $shown,
                'active' => $unit->status === OrgUnitStatus::Active,
            ];
            $units += $this->flatten($children, $unit->id, $shown);
        }

        return $units;
    }
}
