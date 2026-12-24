<?php

declare(strict_types=1);

namespace Tests\Support;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Minishlink\WebPush\VAPID;
use Modules\Notifications\Channels\PushSender;
use Modules\Notifications\Models\NotificationSettings;
use Modules\Notifications\Models\PushSubscription;
use Modules\Users\Models\User;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Throwable;

/**
 * Stands in for the mail server, the push services and WAHA, and keeps what Kani sent to them. Nothing leaves the test.
 */
final class Outbox
{
    /** The secret of every test device, 16 bytes. */
    private const string AUTH = 'kani-test-device';

    /** @var list<array{request: RequestInterface}> */
    private array $pushed = [];

    private readonly MockHandler $pushService;

    private readonly string $devicePublic;

    private readonly string $devicePrivate;

    public function __construct()
    {
        ['publicKey' => $public, 'privateKey' => $private] = VAPID::createVapidKeys();
        ['publicKey' => $this->devicePublic, 'privateKey' => $this->devicePrivate] = VAPID::createVapidKeys();

        config([
            'notifications.push.public_key' => $public,
            'notifications.push.private_key' => $private,
            'notifications.push.subject' => 'https://kani.test',
            'notifications.whatsapp.url' => 'http://waha.test',
            'notifications.whatsapp.api_key' => 'key',
            'notifications.whatsapp.number' => '+9647500000000',
            'notifications.whatsapp.webhook_secret' => 'secret',
            'notifications.whatsapp.seconds_between' => 0,
            'kani.university.name' => 'University of Duhok',
        ]);

        $this->pushService = new MockHandler;
        $stack = HandlerStack::create($this->pushService);
        $stack->push(Middleware::history($this->pushed));
        app()->when(PushSender::class)->needs(ClientInterface::class)->give(fn (): Client => new Client(['handler' => $stack]));

        Http::preventStrayRequests();
    }

    /**
     * What the push services answer, one after the other.
     */
    public function pushServiceSays(int|Throwable ...$answers): self
    {
        $this->pushService->append(...array_map(fn (int|Throwable $answer): Response|Throwable => is_int($answer) ? new Response($answer) : $answer, $answers));

        return $this;
    }

    /**
     * WAHA takes every message, and every session works.
     */
    public function whatsAppWorks(): self
    {
        Http::fake([
            'waha.test/api/sendText' => fn (Request $request) => Http::response(['id' => ['_serialized' => "true_{$request['chatId']}_ID".count(Http::recorded())]]),
            'waha.test/api/sessions/*' => Http::response(['status' => 'WORKING']),
        ]);

        return $this;
    }

    /**
     * A person who can be reached everywhere.
     *
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $settings
     */
    public function person(array $attributes = [], array $settings = [], int $devices = 1): User
    {
        $user = User::factory()->createOne(['locale' => 'en', 'email' => fake()->unique()->safeEmail(), 'email_verified_at' => now(), 'phone' => '+9647501234567', 'phone_verified_at' => now(), ...$attributes]);

        return $this->connect($user, $settings, $devices);
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    public function reachable(User $user, array $settings = [], int $devices = 1): User
    {
        $user->update(['locale' => $user->locale ?? 'en', 'email' => $user->email ?? "u{$user->id}@uod.test", 'email_verified_at' => now(), 'phone' => $user->phone ?? '+9647501234567', 'phone_verified_at' => now()]);

        return $this->connect($user, $settings, $devices);
    }

    public function device(User $user): PushSubscription
    {
        return PushSubscription::query()->create([
            'user_id' => $user->id,
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/'.fake()->unique()->uuid(),
            'p256dh' => $this->devicePublic,
            'auth' => $this->encode(self::AUTH),
            'device_label' => 'Chrome · Android',
        ])->refresh();
    }

    /**
     * What a browser would send when its owner turns push on.
     *
     * @return array<string, string>
     */
    public function browser(string $endpoint = 'https://fcm.googleapis.com/fcm/send/abc'): array
    {
        return ['endpoint' => $endpoint, 'p256dh' => $this->devicePublic, 'auth' => $this->encode(self::AUTH)];
    }

    /**
     * @return list<string> subject lines
     */
    public function emails(): array
    {
        return array_values(array_map(fn ($sent): string => (string) $sent->getOriginalMessage()->getSubject(), Mail::mailer()->getSymfonyTransport()->messages()->all()));
    }

    /**
     * @return list<string> what WAHA was asked to send
     */
    public function whatsApps(): array
    {
        return array_values(Http::recorded(fn (Request $request): bool => str_ends_with($request->url(), '/sendText'))->map(fn (array $pair): string => $pair[0]['text'])->all());
    }

    /**
     * @return list<RequestInterface>
     */
    public function pushRequests(): array
    {
        return array_column($this->pushed, 'request');
    }

    /**
     * What the phones show, decrypted as a browser does it (RFC 8188 and RFC 8291).
     *
     * @return list<array<string, string>>
     */
    public function pushes(): array
    {
        return array_map(function (RequestInterface $request): array {
            $body = (string) $request->getBody();
            $salt = mb_substr($body, 0, 16, '8bit');
            $server = mb_substr($body, 21, 65, '8bit');
            $sealed = mb_substr($body, 86, null, '8bit');
            $device = $this->decode($this->devicePublic);

            $shared = openssl_pkey_derive($this->publicPem($server), $this->privatePem(), 32);
            $key = hash_hkdf('sha256', (string) $shared, 32, "WebPush: info\0".$device.$server, self::AUTH);
            $text = openssl_decrypt(
                mb_substr($sealed, 0, -16, '8bit'),
                'aes-128-gcm',
                hash_hkdf('sha256', $key, 16, "Content-Encoding: aes128gcm\0", $salt),
                OPENSSL_RAW_DATA,
                hash_hkdf('sha256', $key, 12, "Content-Encoding: nonce\0", $salt),
                mb_substr($sealed, -16, null, '8bit'),
            );

            return json_decode(mb_rtrim((string) $text, "\0\x02"), true, flags: JSON_THROW_ON_ERROR);
        }, $this->pushRequests());
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function connect(User $user, array $settings, int $devices): User
    {
        NotificationSettings::query()->change($user->id, ['whatsapp_opted_in_at' => now(), ...$settings]);

        for ($i = 0; $i < $devices; $i++) {
            $this->device($user);
        }

        return $user;
    }

    private function publicPem(string $point): string
    {
        return $this->pem('PUBLIC KEY', hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200').$point);
    }

    private function privatePem(): string
    {
        return $this->pem('EC PRIVATE KEY', hex2bin('30770201010420').$this->decode($this->devicePrivate).hex2bin('a00a06082a8648ce3d030107a144034200').$this->decode($this->devicePublic));
    }

    private function pem(string $name, string $der): string
    {
        return "-----BEGIN {$name}-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END {$name}-----\n";
    }

    private function encode(string $bytes): string
    {
        return mb_rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    private function decode(string $text): string
    {
        return (string) base64_decode(strtr($text, '-_', '+/'), true);
    }
}
