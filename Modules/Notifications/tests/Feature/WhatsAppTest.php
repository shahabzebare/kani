<?php

declare(strict_types=1);

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Modules\Notifications\Actions\CheckWhatsApp;
use Modules\Notifications\Actions\ReceiveWhatsApp;
use Modules\Notifications\Contracts\Notifier;
use Modules\Notifications\Data\NotificationData;
use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Enums\DeliveryStatus;
use Modules\Notifications\Enums\Reason;
use Modules\Notifications\Models\Delivery;
use Modules\Notifications\Models\Notification;
use Modules\Notifications\Models\NotificationSettings;
use Modules\Notifications\Services\WhatsAppStatus;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Models\User;
use Tests\Support\Outbox;

beforeEach(function (): void {
    $this->outbox = new Outbox;
    $this->outbox->whatsAppWorks();

    $this->person = $this->outbox->person(settings: ['whatsapp_opted_in_at' => null], devices: 0);
});

/**
 * @param  array<string, mixed>  $payload
 */
function hook(string $event, array $payload, string $secret = 'secret'): TestResponse
{
    $body = json_encode(['event' => $event, 'session' => 'default', 'payload' => $payload], JSON_THROW_ON_ERROR);

    return test()->call('POST', '/webhooks/whatsapp', server: [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_WEBHOOK_HMAC' => hash_hmac('sha512', $body, $secret),
    ], content: $body);
}

function write(string $text, string $from = '9647509999999@c.us'): void
{
    hook('message', ['id' => 'x', 'from' => $from, 'fromMe' => false, 'body' => $text])->assertNoContent();
}

function wants(User $user): bool
{
    return NotificationSettings::query()->of($user->id)->wantsWhatsApp();
}

it('connects the phone that sends the code, and takes its number', function (): void {
    $this->actingAs($this->person)->post('/notifications/whatsapp')->assertRedirect();
    ['text' => $text, 'url' => $url] = session('inertia.flash_data')['whatsApp'];
    expect($text)->toMatch('/^KANI \d{6}$/')->and($url)->toBe('https://wa.me/9647500000000?text='.rawurlencode($text));

    write($text);

    expect(wants($this->person))->toBeTrue()
        ->and($this->person->refresh()->phone)->toBe('+9647509999999')
        ->and($this->outbox->whatsApps())->toBe(['You now get important messages from University of Duhok here. Send STOP to end them.']);

    $this->delete('/notifications/whatsapp')->assertRedirect();
    expect(wants($this->person))->toBeFalse();
});

it('accepts a code once, and only a few guesses from one phone', function (): void {
    foreach (range(1, 5) as $ignored) {
        write('KANI 000000');
    }

    $this->actingAs($this->person)->post('/notifications/whatsapp');
    write(session('inertia.flash_data')['whatsApp']['text']);

    expect(wants($this->person))->toBeFalse();
});

it('finds the number behind a hidden sender', function (mixed $answer, bool $isFound): void {
    Http::fake(['waha.test/api/default/lids/*' => $answer]);
    $this->actingAs($this->person)->post('/notifications/whatsapp');

    write(session('inertia.flash_data')['whatsApp']['text'], '123456@lid');

    expect(wants($this->person))->toBe($isFound);
})->with([
    'known' => [fn () => Http::response(['lid' => '123456@lid', 'pn' => '9647509999999@c.us']), true],
    'unknown' => [fn () => Http::response(['lid' => '123456@lid', 'pn' => null]), false],
    'no answer' => [fn (): never => throw new ConnectionException('timeout'), false],
]);

it('stops when somebody writes STOP', function (string $word): void {
    NotificationSettings::query()->change($this->person->id, ['whatsapp_opted_in_at' => now()]);

    write($word, '9647501234567@c.us');
    write($word, '9647501234567@c.us');

    expect(wants($this->person))->toBeFalse()
        ->and($this->outbox->whatsApps())->toHaveCount(1);
})->with(['STOP', ' ستۆپ ', 'توقف']);

it('ignores everything else', function (): void {
    write('Hello, when is the exam?');
    write('stop', 'group@g.us');
    hook('message', ['from' => '9647501234567@c.us', 'fromMe' => true, 'body' => 'stop'])->assertNoContent();
    hook('message', ['from' => null])->assertNoContent();
    hook('session.status', ['status' => 'FAILED'])->assertNoContent();

    resolve(ReceiveWhatsApp::class)->handle('other', []);

    expect($this->outbox->whatsApps())->toBe([]);
});

it('refuses a request that WAHA did not sign, or when WhatsApp is not set up', function (): void {
    hook('message', [], 'wrong')->assertForbidden();
    $this->postJson('/webhooks/whatsapp')->assertForbidden();

    config(['notifications.whatsapp.webhook_secret' => null]);
    $this->postJson('/webhooks/whatsapp')->assertNotFound();
    $this->actingAs($this->person)->post('/notifications/whatsapp')->assertNotFound();
});

describe('receipts', function (): void {
    beforeEach(function (): void {
        NotificationSettings::query()->change($this->person->id, ['whatsapp_opted_in_at' => now()]);
        resolve(Notifier::class)->send(new NotificationData('quiz.time_changed', 'one', 'settings', params: ['activity' => 'Midterm', 'course' => 'DB', 'opens' => '–', 'closes' => '–']), [$this->person->id]);
        $this->delivery = Delivery::query()->on(Channel::WhatsApp)->sole();
        $this->ack = fn (mixed $ack) => hook('message.ack', ['id' => "true_55@lid_{$this->delivery->provider_message_id}", 'ack' => $ack])->assertNoContent();
    });

    it('follow a message until it is read, in any order', function (): void {
        ($this->ack)(1);
        expect($this->delivery->refresh()->status)->toBe(DeliveryStatus::Sent);
        ($this->ack)(2);
        expect($this->delivery->refresh()->status)->toBe(DeliveryStatus::Delivered);
        ($this->ack)(3);
        ($this->ack)(2);
        expect($this->delivery->refresh()->status)->toBe(DeliveryStatus::Read)->and($this->delivery->read_at)->not->toBeNull();
    });

    it('report a failure', function (): void {
        ($this->ack)(-1);

        expect($this->delivery->refresh()->reason)->toBe(Reason::Refused);
    });

    it('without a known message do nothing', function (): void {
        ($this->ack)('two');
        hook('message.ack', ['id' => 'nobody', 'ack' => 3])->assertNoContent();

        expect($this->delivery->refresh()->status)->toBe(DeliveryStatus::Sent);
    });
});

describe('the check every minute', function (): void {
    it('tells the administrators once an hour after three failures, and notices when it works again', function (): void {
        $admin = User::factory()->staff(StaffRole::SiteAdmin)->create();
        Http::swap(new Factory);
        Http::fake(['waha.test/*' => Http::sequence([
            Http::response(['status' => 'SCAN_QR_CODE']), Http::response('', 500), Http::response(['status' => 'FAILED']), Http::response(['status' => 'FAILED']), Http::response(['status' => 'WORKING']),
        ])]);
        $check = fn () => resolve(CheckWhatsApp::class)->handle();

        $check();
        $check();
        expect(Notification::query()->count())->toBe(0)->and(resolve(WhatsAppStatus::class)->isAvailable())->toBeTrue();

        $check();
        $check();
        expect(Notification::query()->sole()->user_id)->toBe($admin->id)->and(resolve(WhatsAppStatus::class)->isAvailable())->toBeFalse();

        $check();
        expect(resolve(WhatsAppStatus::class)->isAvailable())->toBeTrue();
    });

    it('counts no answer as a failure, and does nothing when WhatsApp is not set up', function (): void {
        Http::swap(new Factory);
        $asked = 0;
        Http::fake(['waha.test/*' => function () use (&$asked): never {
            $asked++;
            throw new ConnectionException('gone');
        }]);

        foreach (range(1, 3) as $ignored) {
            resolve(CheckWhatsApp::class)->handle();
        }

        expect(resolve(WhatsAppStatus::class)->isAvailable())->toBeFalse();

        config(['notifications.whatsapp.url' => '']);
        resolve(CheckWhatsApp::class)->handle();
        expect($asked)->toBe(3);
    });
});
