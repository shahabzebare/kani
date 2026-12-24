<?php

declare(strict_types=1);

namespace Modules\Notifications\Actions;

use Illuminate\Cache\RateLimiter;
use Modules\Core\Enums\Locale;
use Modules\Notifications\Channels\WhatsAppGateway;
use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Enums\DeliveryStatus;
use Modules\Notifications\Enums\Reason;
use Modules\Notifications\Models\Delivery;
use Modules\Notifications\Models\NotificationSettings;
use Modules\Notifications\Services\ConnectionCodes;
use Modules\Notifications\Services\MessageIds;
use Modules\Notifications\Services\WriteMessage;
use Modules\Users\Contracts\UserContacts;

/**
 * Reads what the WhatsApp server tells: somebody connects or leaves, or a message has arrived on a phone. The server may
 * repeat itself, and then nothing changes.
 */
final readonly class ReceiveWhatsApp
{
    /** In English, Sorani and Badini, and Arabic. */
    private const array STOP = ['stop', 'ستۆپ', 'توقف'];

    /** Wrong codes from one number within an hour. */
    private const int GUESSES = 5;

    public function __construct(
        private WhatsAppGateway $gateway,
        private UserContacts $contacts,
        private ConnectionCodes $codes,
        private MessageIds $ids,
        private RateLimiter $limiter,
        private WriteMessage $write,
        private FallBack $fallBack,
    ) {}

    /**
     * @param  array<array-key, mixed>  $payload
     */
    public function handle(string $event, array $payload): void
    {
        match ($event) {
            'message' => $this->message($payload),
            'message.ack' => $this->receipt($payload),
            default => null,
        };
    }

    /**
     * @param  array<array-key, mixed>  $payload
     */
    private function message(array $payload): void
    {
        $from = $payload['from'] ?? null;
        $text = $payload['body'] ?? null;

        if (($payload['fromMe'] ?? false) === true || ! is_string($from) || ! is_string($text)) {
            return;
        }

        $text = mb_strtolower(mb_trim($text));

        // Most messages are neither. Kani doesn't read, keep or answer them.
        if (in_array($text, self::STOP, true)) {
            $this->leave($this->gateway->phoneOf($from));
        } elseif (preg_match('/^kani\s+(\d{6})$/', $text, $parts) === 1) {
            $this->connect($this->gateway->phoneOf($from), $parts[1]);
        }
    }

    private function connect(?string $phone, string $code): void
    {
        $limit = "notifications.whatsapp.guess.{$phone}";

        if ($phone === null || $this->limiter->tooManyAttempts($limit, self::GUESSES)) {
            return;
        }

        $userId = $this->codes->redeem($code);
        $contact = $userId === null ? null : $this->contacts->findMany([$userId])[$userId] ?? null;

        if ($contact === null) {
            $this->limiter->hit($limit, 3600);

            return;
        }

        $this->contacts->confirmPhone($contact->id, $phone);
        NotificationSettings::query()->change($contact->id, ['whatsapp_opted_in_at' => now(), 'whatsapp_opted_out_at' => null, 'whatsapp_last_inbound_at' => now()]);

        $this->answer($phone, 'notifications.whatsapp.connected', $contact->locale);
    }

    private function leave(?string $phone): void
    {
        if ($phone === null) {
            return;
        }

        $left = null;

        foreach ($this->contacts->findMany($this->contacts->idsByPhone($phone)) as $contact) {
            if (NotificationSettings::query()->of($contact->id)->wantsWhatsApp()) {
                NotificationSettings::query()->change($contact->id, ['whatsapp_opted_out_at' => now(), 'whatsapp_last_inbound_at' => now()]);
                $left = $contact->locale;
            }
        }

        if ($left instanceof Locale) {
            $this->answer($phone, 'notifications.whatsapp.stopped', $left);
        }
    }

    private function answer(string $phone, string $text, Locale $locale): void
    {
        $this->gateway->send($phone, $this->write->text($text, ['university' => config()->string('kani.university.name')], $locale));
    }

    /**
     * How far a message is: 1 has left, 2 is on the phone, 3 and 4 are read, -1 failed. They can arrive in any order.
     *
     * @param  array<array-key, mixed>  $payload
     */
    private function receipt(array $payload): void
    {
        $id = $payload['id'] ?? null;
        $ack = $payload['ack'] ?? null;

        if (! is_string($id) || ! is_int($ack)) {
            return;
        }

        $delivery = Delivery::query()->on(Channel::WhatsApp)->where('provider_message_id', $this->ids->short($id))->first();

        if ($delivery === null || $delivery->status === DeliveryStatus::Read) {
            return;
        }

        if ($ack === 2 && $delivery->status === DeliveryStatus::Sent) {
            $delivery->update(['status' => DeliveryStatus::Delivered, 'delivered_at' => now()]);
        } elseif ($ack >= 3) {
            $delivery->update(['status' => DeliveryStatus::Read, 'delivered_at' => $delivery->delivered_at ?? now(), 'read_at' => now()]);
        } elseif ($ack === -1 && $delivery->status === DeliveryStatus::Sent) {
            $delivery->update(['status' => DeliveryStatus::Failed, 'reason' => Reason::Refused]);
            $this->fallBack->handle($delivery->id);
        }
    }
}
