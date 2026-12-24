<?php

declare(strict_types=1);

namespace Modules\Users\Contracts;

use Modules\Core\Data\SyncLoss;
use Modules\Core\Data\SyncResult;
use Modules\Users\Data\SyncedPerson;

/**
 * How the Sis module writes accounts. Nobody is signed in while it runs, so it checks no abilities, and it announces no
 * event per account.
 *
 * It never deletes an account, never changes a password and never touches the names of an account that staff manage by
 * hand. Saving the same people twice changes nothing the second time.
 */
interface SyncsAccounts
{
    /**
     * Creates and updates accounts. Give it a few hundred people at a time, each only once.
     *
     * Closing an account is only proposed, as a loss. Pass the losses to close() to carry them out.
     *
     * @param  list<SyncedPerson>  $people
     */
    public function save(array $people): SyncResult;

    /**
     * Open accounts from the student system that are not in this complete list of its people.
     *
     * @param  list<string>  $personIds
     * @return list<SyncLoss>
     */
    public function missing(array $personIds): array;

    /**
     * Closes accounts and signs them out. Skips those that staff have taken over or closed in the meantime.
     *
     * @param  list<SyncLoss>  $losses
     */
    public function close(array $losses): SyncResult;

    /**
     * How many open accounts come from the student system.
     */
    public function countOpen(): int;

    /**
     * Every account that is linked to the student system.
     *
     * @return array<array-key, int> user ids, keyed by the id in the student system
     */
    public function ids(): array;
}
