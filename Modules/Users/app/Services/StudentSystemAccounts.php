<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Modules\Core\Data\SyncLoss;
use Modules\Core\Data\SyncResult;
use Modules\Users\Actions\CloseSyncedAccounts;
use Modules\Users\Actions\SaveSyncedAccounts;
use Modules\Users\Contracts\SyncsAccounts;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Models\User;

final readonly class StudentSystemAccounts implements SyncsAccounts
{
    public function __construct(
        private SaveSyncedAccounts $saveAccounts,
        private CloseSyncedAccounts $closeAccounts,
    ) {}

    public function save(array $people): SyncResult
    {
        return $this->saveAccounts->handle($people);
    }

    public function missing(array $personIds): array
    {
        $listed = array_flip($personIds);
        $losses = [];

        foreach (User::query()->openFromStudentSystem()->toBase()->pluck('sis_person_id', 'id') as $userId => $personId) {
            if (is_int($userId) && is_string($personId) && ! isset($listed[$personId])) {
                $losses[] = new SyncLoss($userId, $personId, AccountStatus::Suspended->value);
            }
        }

        return $losses;
    }

    public function close(array $losses): SyncResult
    {
        return $this->closeAccounts->handle($losses);
    }

    public function countOpen(): int
    {
        return User::query()->openFromStudentSystem()->count();
    }

    public function ids(): array
    {
        $ids = [];

        foreach (User::query()->whereNotNull('sis_person_id')->toBase()->pluck('id', 'sis_person_id') as $personId => $userId) {
            if (is_int($userId)) {
                $ids[$personId] = $userId;
            }
        }

        return $ids;
    }
}
