<?php

declare(strict_types=1);

namespace Modules\Notifications\Services;

use Carbon\CarbonImmutable;
use Modules\Notifications\Data\NotificationTypeData;
use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Enums\ChannelRule;
use Modules\Notifications\Enums\DeliveryStatus;
use Modules\Notifications\Enums\Priority;
use Modules\Notifications\Enums\Reason;

/**
 * Decides how one person hears about something. The university's rule comes first, then what the person chose.
 */
final readonly class ChooseChannels
{
    public function __construct(
        private QuietHours $quietHours,
        private PushKeys $pushKeys,
        private WhatsAppStatus $whatsApp,
    ) {}

    /**
     * What is simply not wanted is left out. A message that should have gone out and can't is listed as skipped.
     *
     * @param  array<string, ChannelRule>  $rules  keyed by channel
     * @return list<PlannedDelivery>
     */
    public function for(Recipient $person, NotificationTypeData $type, array $rules, CarbonImmutable $now): array
    {
        $planned = [];

        foreach (Channel::cases() as $channel) {
            $rule = $rules[$channel->value] ?? ChannelRule::Off;

            if ($rule === ChannelRule::Off) {
                continue;
            }

            if (! $this->canReach($person, $channel)) {
                if ($rule === ChannelRule::Required) {
                    $planned[] = new PlannedDelivery($channel, DeliveryStatus::Skipped, Reason::NotConfigured);
                }

                continue;
            }

            if ($rule !== ChannelRule::Required && ! $this->isWanted($person, $type, $channel, $rule)) {
                continue;
            }

            array_push($planned, ...$this->plan($person, $type, $channel, $now));
        }

        return $planned;
    }

    public function canReach(Recipient $person, Channel $channel): bool
    {
        return match ($channel) {
            Channel::Email => $person->contact->email !== null && $person->settings->email_invalid_at === null,
            Channel::Push => $person->deviceIds !== [] && $this->pushKeys->areSet(),
            Channel::WhatsApp => $person->contact->phone !== null && $person->settings->wantsWhatsApp() && $this->whatsApp->isConfigured(),
        };
    }

    private function isWanted(Recipient $person, NotificationTypeData $type, Channel $channel, ChannelRule $rule): bool
    {
        if ($type->priority !== Priority::Critical && ($person->hasMutedCourse || $person->settings->isPaused())) {
            return false;
        }

        return $person->choices[$channel->value] ?? $rule === ChannelRule::DefaultOn;
    }

    /**
     * @return list<PlannedDelivery>
     */
    private function plan(Recipient $person, NotificationTypeData $type, Channel $channel, CarbonImmutable $now): array
    {
        $canWait = $type->priority !== Priority::Critical;

        if ($channel === Channel::Email) {
            return [new PlannedDelivery($channel, $canWait && $type->inSummary && $person->settings->wantsSummary() ? DeliveryStatus::Summary : DeliveryStatus::Pending)];
        }

        if ($channel === Channel::WhatsApp && ! $this->whatsApp->isAvailable()) {
            return [new PlannedDelivery($channel, DeliveryStatus::Skipped, Reason::ChannelUnavailable)];
        }

        $until = $canWait ? $this->quietHours->endsAt($person->settings, $person->contact->timeZone, $now) : null;
        $status = $until instanceof CarbonImmutable ? DeliveryStatus::Deferred : DeliveryStatus::Pending;
        $reason = $until instanceof CarbonImmutable ? Reason::QuietHours : null;

        return array_map(
            fn (?int $deviceId): PlannedDelivery => new PlannedDelivery($channel, $status, $reason, $until, $deviceId),
            $channel === Channel::Push ? $person->deviceIds : [null],
        );
    }
}
