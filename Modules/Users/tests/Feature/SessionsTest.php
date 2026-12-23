<?php

declare(strict_types=1);

use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Models\User;
use Modules\Users\Models\UserSession;
use Modules\Users\Services\DescribeDevice;
use Modules\Users\Services\RevocableSessionHandler;

/**
 * Signs in like a separate browser and returns that browser's session id.
 */
function browser(User $user): string
{
    session()->flush();
    auth()->forgetGuards();
    test()->post('/login', ['identifier' => $user->username, 'password' => 'password'])->assertRedirect('/');

    return session()->getId();
}

/**
 * Opens a page in the browser with this session id.
 */
function openIn(string $sessionId, string $url = '/profile'): TestResponse
{
    session()->flush();
    auth()->forgetGuards();

    return test()->withCookie(config()->string('session.cookie'), $sessionId)->get($url);
}

it('keeps a session under the hash of its id', function (): void {
    $id = browser(User::factory()->create());

    openIn($id)->assertOk();

    expect(session()->getHandler())->toBeInstanceOf(RevocableSessionHandler::class)
        ->and(UserSession::query()->whereHash(hash('sha256', $id))->exists())->toBeTrue();
});

it('lists where a person is signed in', function (): void {
    $user = User::factory()->create();
    browser($user);
    $here = browser($user);

    openIn($here, '/settings')->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Users::Settings')
        ->has('sessions', 2)
        ->where('sessions', fn ($sessions): bool => $sessions->where('isCurrent', true)->pluck('hash')->all() === [hash('sha256', $here)]));
});

it('signs another device out at once', function (): void {
    $user = User::factory()->create();
    $phone = browser($user);
    $here = browser($user);

    openIn($here);
    $this->delete('/settings/sessions/'.hash('sha256', $phone))->assertRedirect('/settings');

    openIn($phone)->assertRedirect('/login');
    openIn($here)->assertOk();
});

it('does not let a running request bring an ended session back', function (): void {
    $sessions = resolve(RevocableSessionHandler::class);

    expect($sessions->open('', ''))->toBeTrue()->and($sessions->close())->toBeTrue();

    $sessions->write('abc', 'data');
    $sessions->end(RevocableSessionHandler::hash('abc'));
    $sessions->write('abc', 'data');

    expect($sessions->read('abc'))->toBe('')->and($sessions->gc(60))->toBeInt();
});

it('signs every other device out', function (): void {
    $user = User::factory()->create();
    $phone = browser($user);
    $here = browser($user);

    openIn($here);
    $this->delete('/settings/sessions')->assertRedirect('/settings');

    openIn($phone)->assertRedirect('/login');
    openIn($here)->assertOk();
});

it('leaves the sessions of other people alone', function (): void {
    $other = browser(User::factory()->create());
    $here = browser(User::factory()->create());

    openIn($here);
    $this->delete('/settings/sessions/'.hash('sha256', $other));

    openIn($other)->assertOk();
});

it('shuts out an account that is no longer active', function (): void {
    $user = User::factory()->create();
    $id = browser($user);
    $user->update(['status' => AccountStatus::Suspended]);

    openIn($id)->assertRedirect('/login');
    expect(UserSession::query()->count())->toBe(0);
});

it('writes down activity every five minutes at most', function (): void {
    $user = User::factory()->create();
    $id = browser($user);

    $this->travel(4)->minutes();
    openIn($id);
    expect(UserSession::query()->sole()->last_activity_at)->toEqual(now()->subMinutes(4));

    $this->travel(2)->minutes();
    openIn($id);
    expect(UserSession::query()->sole()->last_activity_at)->toEqual(now())
        ->and($user->refresh()->last_seen_at)->toEqual(now());
});

it('recognises common devices', function (string $agent, ?string $browser, ?string $system): void {
    $device = new DescribeDevice;

    expect($device->browser($agent))->toBe($browser)->and($device->system($agent))->toBe($system);
})->with([
    ['Mozilla/5.0 (Linux; Android 15; SM-A155F) AppleWebKit/537.36 (KHTML, like Gecko) SamsungBrowser/28.0 Chrome/130.0 Mobile Safari/537.36', 'Samsung Internet', 'Android'],
    ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0 Safari/537.36 Edg/140.0', 'Edge', 'Windows'],
    ['Mozilla/5.0 (iPhone; CPU iPhone OS 19_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/19.0 Mobile/15E148 Safari/604.1', 'Safari', 'iPhone'],
    ['curl/8', null, null],
]);
