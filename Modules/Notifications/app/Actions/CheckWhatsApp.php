<?php

declare(strict_types=1);

namespace Modules\Notifications\Actions;

use Modules\Notifications\Channels\WhatsAppGateway;
use Modules\Notifications\Contracts\Notifier;
use Modules\Notifications\Data\NotificationData;
use Modules\Notifications\Services\WhatsAppStatus;
use Modules\Users\Contracts\StaffAccess;
use Modules\Users\Enums\StaffRole;

/**
 * Asks the WhatsApp server whether it can send, and tells the site admins when it can't.
 */
final readonly class CheckWhatsApp
{
    public function __construct(
        private WhatsAppGateway $gateway,
        private WhatsAppStatus $status,
        private StaffAccess $staff,
        private Notifier $notifier,
    ) {}

    public function handle(): void
    {
        if (! $this->status->isConfigured() || ! $this->status->record($this->gateway->isWorking())) {
            return;
        }

        $this->notifier->send(
            // The hour in the key makes this at most one message an hour.
            new NotificationData('system.whatsapp_unavailable', now()->format('Y-m-d H'), 'admin.notifications.index'),
            $this->staff->holdersOf(StaffRole::SiteAdmin),
        );
    }
}
