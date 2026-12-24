<?php

declare(strict_types=1);

namespace Modules\Sis\Services;

use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Modules\Core\Data\SyncResult;
use Modules\Sis\Enums\SyncEntity;

/**
 * Saves records a few hundred at a time. When the database refuses a group, it is split until only the record that
 * causes it is left out, so that one strange record never keeps 499 others from being saved.
 */
final readonly class SaveInGroups
{
    private const int SIZE = 500;

    /**
     * @template TRecord of object
     *
     * @param  array<array-key, TRecord>  $records  by their id in the student system
     * @param  Closure(list<TRecord>): SyncResult  $save
     */
    public function save(SyncJournal $journal, SyncEntity $entity, array $records, Closure $save): void
    {
        foreach (array_chunk($records, self::SIZE, true) as $group) {
            $this->attempt($journal, $entity, $group, $save);
        }
    }

    /**
     * @template TRecord of object
     *
     * @param  non-empty-array<array-key, TRecord>  $group
     * @param  Closure(list<TRecord>): SyncResult  $save
     */
    private function attempt(SyncJournal $journal, SyncEntity $entity, array $group, Closure $save): void
    {
        try {
            DB::transaction(fn () => $journal->record($entity, $save(array_values($group))));
        } catch (QueryException $queryException) {
            if (count($group) === 1) {
                report($queryException);
                $journal->recordFailure($entity, (string) array_key_first($group));

                return;
            }

            foreach (array_chunk($group, intdiv(count($group) + 1, 2), true) as $half) {
                $this->attempt($journal, $entity, $half, $save);
            }
        }
    }
}
