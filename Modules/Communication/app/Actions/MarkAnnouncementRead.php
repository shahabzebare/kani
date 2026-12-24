<?php

declare(strict_types=1);

namespace Modules\Communication\Actions;

use Modules\Communication\Models\Announcement;
use Modules\Communication\Models\AnnouncementRead;

final readonly class MarkAnnouncementRead
{
    public function handle(Announcement $announcement, int $userId): void
    {
        if ($announcement->isPublished() && $announcement->is_read !== true) {
            AnnouncementRead::query()->insertOrIgnore(['announcement_id' => $announcement->id, 'user_id' => $userId]);
        }
    }
}
