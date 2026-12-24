<?php

declare(strict_types=1);

namespace Modules\Notifications\Data;

use Closure;
use Illuminate\Support\Str;
use Spatie\LaravelData\Data;

/**
 * What a browser hands out when its owner allows push messages.
 */
final class PushDeviceData extends Data
{
    public function __construct(
        public readonly string $endpoint,
        public readonly string $p256dh,
        public readonly string $auth,
    ) {}

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return [
            'endpoint' => ['required', 'string', 'max:1000', static function (string $attribute, mixed $value, Closure $fail): void {
                if (! self::isPushService($value)) {
                    $fail(__('notifications.push.unknown_service'));
                }
            }],
            // A point on the P-256 curve and 16 bytes, in URL-safe Base64.
            'p256dh' => ['required', 'string', 'regex:/^B[A-Za-z0-9_-]{86}=?$/'],
            'auth' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{22}(==)?$/'],
        ];
    }

    /**
     * The server will send requests to this address, so it must not be any address somebody likes.
     */
    private static function isPushService(mixed $value): bool
    {
        $url = is_string($value) ? parse_url($value) : false;
        $host = is_array($url) ? mb_strtolower($url['host'] ?? '') : '';

        $isPlain = is_array($url) && ($url['scheme'] ?? '') === 'https' && ! isset($url['port']) && ! isset($url['user']);

        return $isPlain && Str::is(array_filter(config()->array('notifications.push.hosts'), is_string(...)), $host);
    }
}
