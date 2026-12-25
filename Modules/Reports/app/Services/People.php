<?php

declare(strict_types=1);

namespace Modules\Reports\Services;

use Closure;
use Modules\Reports\Data\PersonData;
use Modules\Users\Contracts\UserDirectory;

final readonly class People
{
    /** Keeps the queries small when a file lists everybody. */
    private const int AT_ONCE = 1000;

    public function __construct(private UserDirectory $users) {}

    /**
     * @param  list<int>  $ids
     * @param  bool  $isIdentified  whether the reader may see student numbers
     * @param  (Closure(int): ?string)|null  $url  the page about a student, where the reader may open one
     * @return array<int, PersonData> keyed by user id
     */
    public function named(array $ids, bool $isIdentified, ?Closure $url = null): array
    {
        $people = [];

        foreach (array_chunk($ids, self::AT_ONCE) as $some) {
            foreach ($this->users->findMany($some) as $id => $person) {
                $people[$id] = new PersonData($id, $person->name, $isIdentified ? $person->studentNumber : null, $url instanceof Closure ? $url($id) : null);
            }
        }

        return $people;
    }
}
