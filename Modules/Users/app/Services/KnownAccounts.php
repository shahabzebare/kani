<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Modules\Users\Models\User;
use Modules\Users\Queries\UserQuery;

/**
 * The accounts that a group of people from outside may belong to or collide with, read in one query and found by any of
 * their identifiers. It is kept up to date while the group is saved.
 */
final class KnownAccounts
{
    /**
     * @var array<string, array<array-key, User>> accounts by column, then by value
     */
    private array $by = ['sis_person_id' => [], 'student_number' => [], 'staff_number' => [], 'username' => [], 'email' => []];

    /**
     * @param  array<string, list<string>>  $values  what to look for in each column
     * @param  bool  $locks  false for a look that saves nothing
     */
    public static function find(array $values, bool $locks = true): self
    {
        $known = new self;
        $query = User::query()->with('staffRoles')->orderBy('id')->when($locks, fn (UserQuery $users): UserQuery => $users->lockForUpdate());

        $query->where(function (UserQuery $any) use ($values): void {
            foreach ($values as $column => $wanted) {
                $any->orWhereIn($column, $wanted);
            }
        });

        foreach ($query->get() as $user) {
            $known->remember($user);
        }

        return $known;
    }

    public function remember(User $user): void
    {
        foreach (array_keys($this->by) as $column) {
            $value = $user->getAttribute($column);

            if (is_string($value)) {
                $this->by[$column][$this->key($column, $value)] = $user;
            }
        }
    }

    public function with(string $column, ?string $value): ?User
    {
        return $value === null ? null : $this->by[$column][$this->key($column, $value)] ?? null;
    }

    /**
     * Whether another account than this one has the value.
     */
    public function isTaken(string $column, string $value, ?User $by = null): bool
    {
        $holder = $this->with($column, $value);

        return $holder instanceof User && $holder !== $by;
    }

    /**
     * The database ignores the case of these two as well.
     */
    private function key(string $column, string $value): string
    {
        return in_array($column, ['username', 'email'], true) ? mb_strtolower($value) : $value;
    }
}
