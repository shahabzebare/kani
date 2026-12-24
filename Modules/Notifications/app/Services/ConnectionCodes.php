<?php

declare(strict_types=1);

namespace Modules\Notifications\Services;

use Illuminate\Contracts\Cache\Repository;

/**
 * The codes that connect a WhatsApp number to an account. The person sends theirs from the phone, which proves that the
 * number is their own and that they want messages there.
 */
final readonly class ConnectionCodes
{
    public const int MINUTES = 15;

    public function __construct(private Repository $cache) {}

    /**
     * Six digits that nobody else has at the moment.
     */
    public function issue(int $userId): string
    {
        do {
            $code = (string) random_int(100_000, 999_999);
        } while (! $this->cache->add($this->key($code), $userId, now()->addMinutes(self::MINUTES)));

        return $code;
    }

    /**
     * Whose code it is. It works once.
     */
    public function redeem(string $code): ?int
    {
        $userId = $this->cache->pull($this->key($code));

        return is_numeric($userId) ? (int) $userId : null;
    }

    private function key(string $code): string
    {
        return 'notifications.whatsapp.code.'.hash_hmac('sha256', $code, config()->string('app.key'));
    }
}
