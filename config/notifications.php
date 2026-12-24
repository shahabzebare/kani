<?php

declare(strict_types=1);

return [

    /*
     * Days until notifications are deleted: read ones, all of them, and the record of what was sent.
     */
    'keep_read_days' => 180,
    'keep_days' => 365,
    'keep_deliveries_days' => 90,

    /*
     * Web push. Make the keys once with "php artisan kani:push-keys". New keys switch push off on every device until
     * its owner turns it on again.
     */
    'push' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        // Where the push services can reach the people who run this site: a mailto: or https: address.
        'subject' => env('VAPID_SUBJECT', env('APP_URL')),
        // Browsers name the address to send to, so only the known push services are accepted.
        'hosts' => ['fcm.googleapis.com', '*.push.services.mozilla.com', '*.push.apple.com', '*.notify.windows.com'],
    ],

    /*
     * WhatsApp through a WAHA server. It stays off until all of these are set. In WAHA, send the events "message" and
     * "message.ack" to https://your-site/webhooks/whatsapp with the secret as the HMAC key.
     */
    'whatsapp' => [
        'url' => env('WAHA_URL'),
        'api_key' => env('WAHA_API_KEY'),
        'session' => env('WAHA_SESSION', 'default'),
        // The university's number, in the form +9647501234567.
        'number' => env('WAHA_NUMBER'),
        'webhook_secret' => env('WAHA_WEBHOOK_SECRET'),
        // WhatsApp blocks numbers that send too fast. These limits are careful guesses.
        'seconds_between' => (int) env('WHATSAPP_SECONDS_BETWEEN', 4),
        'daily_limit' => (int) env('WHATSAPP_DAILY_LIMIT', 1000),
        'daily_limit_per_person' => 5,
    ],

];
