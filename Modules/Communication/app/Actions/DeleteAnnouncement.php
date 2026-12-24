<?php

declare(strict_types=1);

namespace Modules\Communication\Actions;

use Modules\Communication\Models\Announcement;

/**
 * Takes an announcement away from its readers. The row stays, because people may have acted on it.
 */
final readonly class DeleteAnnouncement
{
    public function handle(int $id, int $userId): void
    {
        Announcement::query()->whereKey($id)->update(['deleted_at' => now(), 'deleted_by' => $userId]);
    }
}
