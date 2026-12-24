<?php

declare(strict_types=1);

namespace Modules\Notifications\Services;

use Illuminate\Contracts\Cache\Repository;

/**
 * Whether WhatsApp messages can go out at the moment. RunCheckWhatsApp asks the server every minute.
 */
final readonly class WhatsAppStatus
{
    /** One missed answer is not a failure yet. */
    private const int FAILURES = 3;

    private const string KEY = 'notifications.whatsapp.failures';

    public function __construct(private Repository $cache) {}

    public function isConfigured(): bool
    {
        $settings = config()->array('notifications.whatsapp');

        return array_all(['url', 'api_key', 'number', 'webhook_secret'], fn (string $key): bool => is_string($settings[$key] ?? null) && $settings[$key] !== '');
    }

    public function isAvailable(): bool
    {
        return $this->isConfigured() && $this->failures() < self::FAILURES;
    }

    /**
     * @return bool whether WhatsApp counts as unavailable now
     */
    public function record(bool $works): bool
    {
        $failures = $works ? 0 : $this->failures() + 1;
        $this->cache->put(self::KEY, $failures, 3600);

        return $failures >= self::FAILURES;
    }

    private function failures(): int
    {
        $failures = $this->cache->get(self::KEY, 0);

        return is_numeric($failures) ? (int) $failures : 0;
    }
}
