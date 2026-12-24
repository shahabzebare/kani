<?php

declare(strict_types=1);

namespace Modules\Sis\Actions;

use Modules\Core\Data\SyncLoss;
use Modules\Courses\Contracts\SyncsCourses;
use Modules\Sis\Enums\SyncEntity;
use Modules\Sis\Services\SyncJournal;
use Modules\Users\Contracts\SyncsAccounts;

final readonly class CarryOutRemovals
{
    private const int GROUP = 500;

    public function __construct(
        private SyncsAccounts $accounts,
        private SyncsCourses $courses,
    ) {}

    /**
     * Call it inside a transaction.
     *
     * @param  list<SyncLoss>  $accounts
     * @param  list<SyncLoss>  $members
     */
    public function handle(SyncJournal $journal, array $accounts, array $members): void
    {
        foreach (array_chunk($accounts, self::GROUP) as $some) {
            $journal->record(SyncEntity::User, $this->accounts->close($some));
        }

        foreach (array_chunk($members, self::GROUP) as $some) {
            $journal->record(SyncEntity::Membership, $this->courses->removeMembers($some));
        }
    }
}
