<?php

declare(strict_types=1);

namespace Modules\Communication\Services;

use Modules\Communication\Models\Announcement;
use Modules\Communication\Models\DiscussionPost;
use Modules\Users\Contracts\KeepsAccounts;

/**
 * What people wrote stays readable, so their account stays too.
 */
final readonly class CommunicationRecords implements KeepsAccounts
{
    public function hasRecordsOf(int $userId): bool
    {
        return Announcement::query()->where('author_id', $userId)->exists()
            || DiscussionPost::query()->where('author_id', $userId)->exists();
    }
}
