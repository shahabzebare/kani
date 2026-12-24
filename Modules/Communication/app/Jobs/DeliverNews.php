<?php

declare(strict_types=1);

namespace Modules\Communication\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\UniqueFor;
use Modules\Communication\Actions\NotifyAboutAnnouncements;
use Modules\Communication\Actions\NotifyAboutPosts;
use Modules\Communication\Actions\PublishPlannedAnnouncements;

/**
 * Publishes what is planned for now, and tells people about new announcements and posts.
 */
#[UniqueFor(600)]
final class DeliverNews implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public function handle(PublishPlannedAnnouncements $publish, NotifyAboutAnnouncements $announcements, NotifyAboutPosts $posts): void
    {
        $publish->handle();
        $announcements->handle();
        $posts->handle();
    }
}
