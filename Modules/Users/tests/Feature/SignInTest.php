<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Events\AccountLocked;
use Modules\Users\Events\UserSignedIn;
use Modules\Users\Mail\AccountMail;
use Modules\Users\Models\User;
use Modules\Users\Models\UserSession;
use Modules\Users\Services\PasswordHasher;

beforeEach(fn () => app()->setLocale('en'));

it('shows the sign-in page', function (): void {
    $this->get('/login')->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Users::SignIn')
        ->where('signInUrl', route('login.store'))
        ->where('forgottenPasswordUrl', route('password.request')));
});

it('signs in with any identifier', function (string $typed): void {
    $user = User::factory()->create([
        'username' => 'azad.karim',
        'student_number' => 'CS2024001',
        'staff_number' => '7001',
        'email' => 'azad@example.edu',
    ]);

    $this->post('/login', ['identifier' => $typed, 'password' => 'password'])->assertRedirect('/');

    $this->assertAuthenticatedAs($user);
})->with(['azad.karim', ' Azad.Karim ', 'CS2024001', 'cs2024001', '7001', '٧٠٠١', 'AZAD@example.edu']);

it('prefers the username when an identifier fits two accounts', function (): void {
    User::factory()->create(['student_number' => '5001']);
    $owner = User::factory()->create(['username' => '5001']);

    $this->post('/login', ['identifier' => '5001', 'password' => 'password']);

    $this->assertAuthenticatedAs($owner);
});

it('records the sign-in with three queries', function (): void {
    Event::fake([UserSignedIn::class]);
    $user = User::factory()->create(['username' => 'azad', 'password' => resolve(PasswordHasher::class)->make('password')]);

    // Two more read the result below.
    $this->expectsDatabaseQueryCount(3 + 2);
    $this->post('/login', ['identifier' => 'azad', 'password' => 'password'], ['User-Agent' => 'Phone'])->assertRedirect('/');

    $session = UserSession::query()->withHash()->sole();

    expect($session->user_id)->toBe($user->id)
        ->and($session->user_agent)->toBe('Phone')
        ->and($session->hash)->toBe(hash('sha256', session()->getId()))
        ->and($user->refresh()->last_login_at)->toEqual(now());
    Event::assertDispatched(fn (UserSignedIn $event): bool => $event->userId === $user->id);
});

it('goes on to the page the person wanted', function (): void {
    User::factory()->create(['username' => 'azad']);

    $this->get('/profile')->assertRedirect('/login');
    $this->post('/login', ['identifier' => 'azad', 'password' => 'password'])->assertRedirect('/profile');
});

it('replaces an old hash on sign-in', function (string $hash): void {
    $user = User::factory()->create(['username' => 'azad', 'password' => $hash]);

    $this->post('/login', ['identifier' => 'azad', 'password' => 'password'])->assertRedirect('/');

    expect($user->refresh()->password)->toStartWith('$argon2id$')
        ->and(resolve(PasswordHasher::class)->check('password', $user->password))->toBeTrue();
})->with([
    'bcrypt' => '$2y$04$JyQ7aoUbgTWa9W6/kzhWUuqootK3mELIrVSVME4Td3UDfvcHPjlje',
    'Moodle SHA-512' => crypt('password', '$6$rounds=1000$kanikanikani$'),
]);

it('reads an imported hash of the password as it was typed', function (): void {
    User::factory()->create(['username' => 'azad', 'password' => password_hash('نهێنی١٢٣', PASSWORD_BCRYPT, ['cost' => 4])]);

    $this->post('/login', ['identifier' => 'azad', 'password' => 'نهێنی١٢٣'])->assertRedirect('/');
});

it('answers every failure in the same way', function (Closure $prepare): void {
    $prepare();

    $this->post('/login', ['identifier' => 'azad', 'password' => 'password'])
        ->assertSessionHasErrors(['identifier' => 'The username or password is wrong. Check both and try again.']);
    $this->assertGuest();
})->with([
    'unknown' => fn (): Closure => fn (): null => null,
    'wrong password' => fn (): Closure => fn (): User => User::factory()->create(['username' => 'azad', 'password' => resolve(PasswordHasher::class)->make('another one')]),
    'no password yet' => fn (): Closure => fn (): User => User::factory()->create(['username' => 'azad', 'password' => null, 'status' => AccountStatus::Pending]),
    'suspended' => fn (): Closure => fn (): User => User::factory()->create(['username' => 'azad', 'status' => AccountStatus::Suspended]),
    'archived' => fn (): Closure => fn (): User => User::factory()->create(['username' => 'azad', 'status' => AccountStatus::Archived]),
    'old temporary password' => fn (): Closure => fn (): User => User::factory()->create(['username' => 'azad', 'must_change_password' => true, 'temp_password_expires_at' => now()->subMinute()]),
]);

it('slows down guessing from one address', function (): void {
    User::factory()->create(['username' => 'azad']);

    foreach (range(1, 5) as $ignored) {
        $this->post('/login', ['identifier' => 'azad', 'password' => 'wrong']);
    }

    $this->post('/login', ['identifier' => 'azad', 'password' => 'password'])
        ->assertSessionHasErrors(['identifier' => 'Too many attempts. Wait 1 min, then try again.']);
    $this->assertGuest();

    $this->travel(61)->seconds();
    $this->post('/login', ['identifier' => 'azad', 'password' => 'password'])->assertRedirect('/');
});

it('locks an account for a while and looks the same for one that does not exist', function (?array $account): void {
    Mail::fake();
    Event::fake([AccountLocked::class]);
    $user = $account === null ? null : User::factory()->create(['username' => 'azad', ...$account]);

    foreach (range(1, 10) as $try) {
        $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$try}"])->post('/login', ['identifier' => 'azad', 'password' => 'wrong']);
    }

    $this->post('/login', ['identifier' => 'azad', 'password' => 'password'])
        ->assertSessionHasErrors(['identifier' => 'Too many attempts. Wait 15 min, then try again.']);

    if ($user !== null) {
        expect($user->refresh()->locked_until)->toEqual(now()->addMinutes(15));
        Mail::assertQueued(AccountMail::class, $user->email);
        Event::assertDispatchedTimes(AccountLocked::class, 1);
        $this->travel(16)->minutes();
        $this->post('/login', ['identifier' => 'azad', 'password' => 'password'])->assertRedirect('/');
    }
})->with([
    'existing' => [['email' => 'azad@example.edu', 'email_verified_at' => '2026-01-01']],
    'unknown' => [null],
]);

it('never locks an exempt account or when locking is off', function (array $account, int $threshold): void {
    config()->set('kani.accounts.lockout_threshold', $threshold);
    $user = User::factory()->create(['username' => 'azad', ...$account]);

    foreach (range(1, 4) as $try) {
        $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$try}"])->post('/login', ['identifier' => 'azad', 'password' => 'wrong']);
    }

    expect($user->refresh()->locked_until)->toBeNull();
})->with([[['lockout_exempt' => true], 2], [[], 0]]);

it('signs out and ends the session', function (): void {
    User::factory()->create(['username' => 'azad']);
    $this->post('/login', ['identifier' => 'azad', 'password' => 'password']);

    $this->withCookie(config()->string('session.cookie'), session()->getId())->post('/logout')->assertRedirect('/login');

    $this->assertGuest();
    expect(UserSession::query()->count())->toBe(0);
});
