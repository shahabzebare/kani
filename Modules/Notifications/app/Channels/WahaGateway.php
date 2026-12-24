<?php

declare(strict_types=1);

namespace Modules\Notifications\Channels;

use GuzzleHttp\Exception\ConnectException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Modules\Notifications\Enums\Reason;
use Modules\Notifications\Services\MessageIds;

/**
 * Talks to a WAHA server, https://waha.devlike.pro.
 */
final readonly class WahaGateway implements WhatsAppGateway
{
    /** cURL's codes for "no such host" and "can't connect". Only then is it certain that nothing was sent. */
    private const array NOT_CONNECTED = [6, 7];

    public function __construct(
        private Factory $http,
        private MessageIds $ids,
    ) {}

    public function send(string $phone, string $text): Outcome
    {
        try {
            $response = $this->request()->post('/api/sendText', [
                'session' => $this->session(),
                'chatId' => mb_ltrim($phone, '+').'@c.us',
                'text' => $text,
            ]);
        } catch (ConnectionException $connectionException) {
            return $this->wasNeverConnected($connectionException)
                ? Outcome::tryLater($connectionException->getMessage())
                : Outcome::failed(Reason::Unconfirmed, $connectionException->getMessage());
        }

        if ($response->successful()) {
            return Outcome::sent($this->idIn($response));
        }

        $error = "HTTP {$response->status()}: {$response->body()}";

        return match (true) {
            $response->status() === 429 => Outcome::tryLater($error),
            // WAHA failed on the way, and WhatsApp may have the message already.
            $response->serverError() => Outcome::failed(Reason::Unconfirmed, $error),
            default => Outcome::failed(Reason::Refused, $error),
        };
    }

    public function isWorking(): bool
    {
        try {
            return $this->request()->get('/api/sessions/'.rawurlencode($this->session()))->json('status') === 'WORKING';
        } catch (ConnectionException) {
            return false;
        }
    }

    public function phoneOf(string $chatId): ?string
    {
        if (str_ends_with($chatId, '@lid')) {
            try {
                $chatId = $this->request()->get('/api/'.rawurlencode($this->session()).'/lids/'.rawurlencode($chatId))->json('pn');
            } catch (ConnectionException) {
                return null;
            }
        }

        return is_string($chatId) && preg_match('/^([1-9]\d{7,14})@(c\.us|s\.whatsapp\.net)$/', $chatId, $parts) === 1 ? "+{$parts[1]}" : null;
    }

    private function request(): PendingRequest
    {
        return $this->http
            ->baseUrl(config()->string('notifications.whatsapp.url'))
            ->withHeader('X-Api-Key', config()->string('notifications.whatsapp.api_key'))
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(20);
    }

    private function session(): string
    {
        return config()->string('notifications.whatsapp.session');
    }

    /**
     * Where the id is depends on the engine that WAHA runs.
     */
    private function idIn(Response $response): ?string
    {
        foreach (['id._serialized', 'id', 'key.id'] as $place) {
            $id = $response->json($place);

            if (is_string($id)) {
                return $this->ids->short($id);
            }
        }

        return null;
    }

    private function wasNeverConnected(ConnectionException $exception): bool
    {
        $cause = $exception->getPrevious();

        return $cause instanceof ConnectException && in_array($cause->getHandlerContext()['errno'] ?? null, self::NOT_CONNECTED, true);
    }
}
