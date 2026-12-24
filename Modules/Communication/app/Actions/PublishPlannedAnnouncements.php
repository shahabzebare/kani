<?php

declare(strict_types=1);

namespace Modules\Communication\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Communication\Enums\AnnouncementStatus;
use Modules\Communication\Models\Announcement;

/**
 * Publishes what was planned for now. Its readers are told at once, because there was time to correct it before.
 */
final readonly class PublishPlannedAnnouncements
{
    public function handle(): void
    {
        Announcement::query()->notDeleted()->where('status', AnnouncementStatus::Scheduled)->where('publish_at', '<=', now())->update([
            'status' => AnnouncementStatus::Published,
            'published_at' => DB::raw('publish_at'),
            'notify_at' => DB::raw('publish_at'),
        ]);
    }
}
