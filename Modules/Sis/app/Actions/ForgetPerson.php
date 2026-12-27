<?php

declare(strict_types=1);

namespace Modules\Sis\Actions;

use Modules\Sis\Enums\SyncEntity;
use Modules\Sis\Models\SyncChangeRecord;
use Modules\Sis\Models\SyncProblemRecord;
use Modules\Sis\Models\UploadRow;

/**
 * Removes a person's names, numbers and contacts from the log and from uploaded lists when their account is erased.
 */
final readonly class ForgetPerson
{
    public function handle(int $userId): void
    {
        SyncChangeRecord::query()->where('entity', SyncEntity::User->value)->where('subject_id', $userId)->update(['before' => null, 'after' => null]);
        SyncProblemRecord::query()->where('entity', SyncEntity::User)->where('subject_id', $userId)->delete();
        UploadRow::query()->where('user_id', $userId)->delete();
    }
}
