<?php

declare(strict_types=1);

namespace Modules\Notifications\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Modules\Notifications\Jobs\RunReceiveWhatsApp;
use Modules\Notifications\Models\NotificationSettings;
use Modules\Notifications\Services\ConnectionCodes;
use Modules\Notifications\Services\WhatsAppStatus;
use Modules\Users\Contracts\CurrentUser;

final readonly class WhatsAppController
{
    /** All that Kani needs to know about a message. The rest is not kept, not even on the queue. */
    private const array FIELDS = ['id', 'from', 'fromMe', 'body', 'ack'];

    public function __construct(
        private CurrentUser $me,
        private WhatsAppStatus $status,
    ) {}

    /**
     * Gives the person a code to send from their own WhatsApp.
     */
    public function store(ConnectionCodes $codes): RedirectResponse
    {
        abort_unless($this->status->isConfigured(), 404);

        $text = 'KANI '.$codes->issue($this->me->id());
        $number = mb_ltrim(config()->string('notifications.whatsapp.number'), '+');

        Inertia::flash('whatsApp', ['text' => $text, 'url' => "https://wa.me/{$number}?text=".rawurlencode($text)]);

        return back();
    }

    public function destroy(): RedirectResponse
    {
        NotificationSettings::query()->change($this->me->id(), ['whatsapp_opted_out_at' => now()]);

        return back();
    }

    /**
     * What the WAHA server tells. It signs every request with the shared secret.
     */
    public function receive(Request $request): Response
    {
        abort_unless($this->status->isConfigured(), 404);

        $signature = hash_hmac('sha512', $request->getContent(), config()->string('notifications.whatsapp.webhook_secret'));
        abort_unless(hash_equals($signature, (string) $request->header('X-Webhook-Hmac')), 403);

        $event = $request->json('event');
        $payload = $request->json('payload');

        if (is_string($event) && is_array($payload) && in_array($event, ['message', 'message.ack'], true)) {
            dispatch(new RunReceiveWhatsApp($event, Arr::only($payload, self::FIELDS)));
        }

        return response()->noContent();
    }
}
