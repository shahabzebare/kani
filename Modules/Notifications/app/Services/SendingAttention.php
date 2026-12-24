<?php

declare(strict_types=1);

namespace Modules\Notifications\Services;

use Modules\Core\Contracts\ProvidesAttention;
use Modules\Core\Data\AttentionData;
use Modules\Core\Enums\AttentionTone;
use Modules\Notifications\Enums\DeliveryStatus;
use Modules\Notifications\Models\Delivery;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

/**
 * Tells the site admin when messages don't arrive.
 */
final readonly class SendingAttention implements ProvidesAttention
{
    /** A few always fail, such as to an address that is no longer used. */
    private const int MANY = 10;

    public function __construct(
        private CurrentUser $me,
        private WhatsAppStatus $whatsApp,
    ) {}

    public function attention(): array
    {
        if (! $this->me->can(Ability::ManageSettings)) {
            return [];
        }

        $attention = [];

        if ($this->whatsApp->isConfigured() && ! $this->whatsApp->isAvailable()) {
            $attention[] = $this->tell('whatsapp', AttentionTone::Danger, route('admin.notifications.index', absolute: false));
        }

        $failed = Delivery::query()->withStatus(DeliveryStatus::Failed)->where('updated_at', '>', now()->subDay())->count();

        if ($failed >= self::MANY) {
            $attention[] = $this->tell('failed', AttentionTone::Warning, route('admin.notifications.log', ['status' => DeliveryStatus::Failed->value], false), ['count' => $failed]);
        }

        return $attention;
    }

    /**
     * @param  array<string, int>  $params
     */
    private function tell(string $what, AttentionTone $tone, string $url, array $params = []): AttentionData
    {
        return new AttentionData("notifications.{$what}", $tone, __("notifications.attention.{$what}_title", $params), __("notifications.attention.{$what}_text"), $url, __("notifications.attention.{$what}_action"));
    }
}
