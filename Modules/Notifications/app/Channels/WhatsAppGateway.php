<?php

declare(strict_types=1);

namespace Modules\Notifications\Channels;

/**
 * The server that sends WhatsApp messages from the university's number. Another provider can take WAHA's place here.
 */
interface WhatsAppGateway
{
    /**
     * @param  string  $phone  in the form "+9647501234567"
     */
    public function send(string $phone, string $text): Outcome;

    /**
     * Whether the university's number is connected and can send now.
     */
    public function isWorking(): bool;

    /**
     * WhatsApp sometimes names a sender by a hidden id in place of the number. Null when the server doesn't know it.
     *
     * @param  string  $chatId  as it came in a message, "9647501234567@c.us" or "123456@lid"
     */
    public function phoneOf(string $chatId): ?string;
}
