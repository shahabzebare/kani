<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Illuminate\Container\Attributes\Scoped;
use Modules\Core\Contracts\VersionedCache;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Models\StaffRoleAssignment;
use Modules\Users\Models\User;

/**
 * The staff roles of the people one request asks about. Scoped, so Octane drops it with the request.
 */
#[Scoped]
final class RoleStore
{
    /**
     * @var array<int, list<array{role: StaffRole, unit: int|null}>>
     */
    private array $loaded = [];

    public function __construct(private readonly VersionedCache $cache) {}

    /**
     * Empty for an account that is not active, so that nothing is allowed.
     *
     * @return list<array{role: StaffRole, unit: int|null}>
     */
    public function rolesOf(int $userId): array
    {
        return $this->loaded[$userId] ??= array_map(
            fn (array $row): array => ['role' => StaffRole::from($row[0]), 'unit' => $row[1]],
            $this->cache->remember($this->key($userId), fn (): array => $this->query($userId)),
        );
    }

    /**
     * Call it in every Action that changes a person's roles or account status.
     */
    public function forget(int $userId): void
    {
        unset($this->loaded[$userId]);
        $this->cache->forget($this->key($userId));
    }

    /**
     * @return list<array{string, int|null}>
     */
    private function query(int $userId): array
    {
        $rows = StaffRoleAssignment::query()
            ->heldBy($userId)
            ->whereIn('user_id', User::query()->active()->select('id'))
            ->orderBy('id')
            ->get(['role', 'org_unit_id']);

        return array_values(array_map(
            fn (StaffRoleAssignment $row): array => [$row->role->value, $row->org_unit_id],
            $rows->all(),
        ));
    }

    private function key(int $userId): string
    {
        return "users:roles:{$userId}";
    }
}
