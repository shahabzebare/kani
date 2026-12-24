<?php

declare(strict_types=1);

namespace Modules\Sis\Actions;

use Modules\Sis\Enums\SyncEntity;
use Modules\Sis\Models\SyncChangeRecord;
use Modules\Sis\Models\SyncProblemRecord;

/**
 * Removes a person's names, numbers and contacts from the log when their account is erased.
 */
final readonly class ForgetPerson
{
    public function handle(int $userId): void
    {
        SyncChangeRecord::query()->where('entity', SyncEntity::User->value)->where('subject_id', $userId)->update(['before' => null, 'after' => null]);
        SyncProblemRecord::query()->where('entity', SyncEntity::User)->where('subject_id', $userId)->delete();
    }
}
