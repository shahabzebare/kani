<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;
use Modules\Users\Actions\IssueAccountToken;
use Modules\Users\Actions\SetPassword;
use Modules\Users\Enums\AccountMessage;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Enums\TokenPurpose;
use Modules\Users\Events\PasswordChanged;
use Modules\Users\Mail\AccountMail;
use Modules\Users\Models\AccountToken;
use Modules\Users\Models\PasswordHistory;
use Modules\Users\Models\User;
use Modules\Users\Services\PasswordHasher;

beforeEach(function (): void {
    app()->setLocale('en');
    Mail::fake();
});

function reachable(array $attributes = []): User
{
    return User::factory()->create(['username' => 'azad', 'email' => 'azad@example.edu', 'email_verified_at' => now(), ...$attributes]);
}

it('emails a link that sets a new password', function (): void {
    $user = reachable(['locked_until' => now()->addHour(), 'locale' => 'ar']);

    $this->get('/forgot-password')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('Users::ForgottenPassword')->where('isSent', false));
    $this->post('/forgot-password', ['identifier' => 'azad'])->assertRedirect('/forgot-password');
    $this->get('/forgot-password')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('isSent', true));

    $url = '';
    Mail::assertQueued(function (AccountMail $mail) use (&$url): bool {
        $url = (string) $mail->url;

        return $mail->kind === AccountMessage::PasswordReset && $mail->hasTo('azad@example.edu') && $mail->locale === 'ar' && $mail->queue === 'notifications';
    });

    $this->get($url)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('Users::SetPassword')->where('saveUrl', $url)->where('isNewAccount', false));
    $this->post($url, ['password' => 'blue river stone', 'passwordAgain' => 'blue river stone'])->assertRedirect('/');

    $this->assertAuthenticatedAs($user);
    expect(resolve(PasswordHasher::class)->check('blue river stone', $user->refresh()->password))->toBeTrue()
        ->and($user->locked_until)->toBeNull();
    Mail::assertQueued(fn (AccountMail $mail): bool => $mail->kind === AccountMessage::PasswordChanged);

    // The link works once.
    auth()->logout();
    $this->get($url)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('saveUrl', null));
    $this->post($url, ['password' => 'green river stone', 'passwordAgain' => 'green river stone'])->assertSessionHasErrors('password');
});

it('stays silent when it can not send', function (?array $account): void {
    if ($account !== null) {
        reachable($account);
    }

    $this->post('/forgot-password', ['identifier' => 'azad'])->assertRedirect('/forgot-password');

    Mail::assertNothingQueued();
})->with([
    'unknown' => [null],
    'unconfirmed email' => [['email_verified_at' => null]],
    'suspended' => [['status' => AccountStatus::Suspended]],
]);

it('sends three links an hour to an account and answers ten requests from an address', function (): void {
    reachable();

    foreach (range(1, 11) as $ignored) {
        $this->post('/forgot-password', ['identifier' => 'azad'])->assertRedirect('/forgot-password');
    }

    Mail::assertQueuedCount(3);
    expect(AccountToken::query()->count())->toBe(1);
});

it('keeps the link when the new password is refused, until it expires', function (): void {
    $token = resolve(IssueAccountToken::class)->handle(reachable(), TokenPurpose::PasswordReset);
    $url = route('password.set.store', $token);

    $this->post($url, ['password' => 'azad', 'passwordAgain' => 'azad'])->assertSessionHasErrors('password');
    expect(AccountToken::query()->sole()->used_at)->toBeNull();

    $this->travel(61)->minutes();
    $this->post($url, ['password' => 'blue river stone', 'passwordAgain' => 'blue river stone'])
        ->assertSessionHasErrors(['password' => 'This link has expired or was already used.']);
});

it('activates a new account and confirms its email', function (): void {
    $user = User::factory()->create(['status' => AccountStatus::Pending, 'password' => null, 'email' => 'new@example.edu']);
    $token = resolve(IssueAccountToken::class)->handle($user, TokenPurpose::Activation);

    $this->get(route('password.set', $token))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('isNewAccount', true));
    $this->post(route('password.set.store', $token), ['password' => 'blue river stone', 'passwordAgain' => 'blue river stone'])->assertRedirect('/');

    expect($user->refresh()->status)->toBe(AccountStatus::Active)->and($user->email_verified_at)->toEqual(now());
});

it('does not open a closed account with an old link', function (): void {
    $user = reachable();
    $token = resolve(IssueAccountToken::class)->handle($user, TokenPurpose::PasswordReset);
    $user->update(['status' => AccountStatus::Suspended]);

    $this->post(route('password.set.store', $token), ['password' => 'blue river stone', 'passwordAgain' => 'blue river stone'])->assertSessionHasErrors('password');
    $this->assertGuest();
});

it('changes the password of a signed-in person', function (): void {
    Event::fake([PasswordChanged::class]);
    $user = reachable();

    $this->actingAs($user)->get('/change-password')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Users::ChangePassword')->where('cancelUrl', route('settings'))->where('minLength', 8));
    $this->put('/change-password', ['currentPassword' => 'wrong', 'password' => 'blue river stone', 'passwordAgain' => 'blue river stone'])
        ->assertSessionHasErrors(['currentPassword' => "This isn't your current password."]);
    $this->put('/change-password', ['currentPassword' => 'password', 'password' => 'blue river stone', 'passwordAgain' => 'blue river stone '])
        ->assertSessionHasErrors('passwordAgain');
    $this->put('/change-password', ['currentPassword' => 'password', 'password' => ' blue river stone ', 'passwordAgain' => ' blue river stone '])
        ->assertRedirect('/settings');

    expect(resolve(PasswordHasher::class)->check(' blue river stone ', $user->refresh()->password))->toBeTrue();
    Event::assertDispatched(fn (PasswordChanged $event): bool => $event->userId === $user->id && $event->actorId === $user->id);
});

it('stops guessing the current password', function (): void {
    $this->actingAs(reachable());

    foreach (range(1, 5) as $ignored) {
        $this->put('/change-password', ['currentPassword' => 'wrong', 'password' => 'blue river stone', 'passwordAgain' => 'blue river stone']);
    }

    $this->put('/change-password', ['currentPassword' => 'password', 'password' => 'blue river stone', 'passwordAgain' => 'blue river stone'])
        ->assertSessionHasErrors(['currentPassword' => 'Too many attempts. Wait 1 min, then try again.']);
});

it('holds a person with a temporary password until they choose their own', function (): void {
    $user = reachable(['must_change_password' => true, 'temp_password_expires_at' => now()->addDay()]);
    $this->actingAs($user);

    $this->get('/profile')->assertRedirect('/change-password');
    $this->put('/preferences', ['locale' => 'en'])->assertRedirect('/profile');
    $this->get('/change-password')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('cancelUrl', null));
    $this->put('/change-password', ['password' => 'blue river stone', 'passwordAgain' => 'blue river stone'])->assertRedirect('/');
    $this->get('/profile')->assertOk();

    expect($user->refresh()->temp_password_expires_at)->toBeNull();
});

it('refuses weak passwords', function (string $password, string $message): void {
    $user = reachable(['username' => 'azad.karim', 'phone' => '+9647501234567', 'student_number' => 'CS2024001', 'password' => resolve(PasswordHasher::class)->make('red river stone')]);

    expect(fn () => resolve(SetPassword::class)->handle($user, $password))->toThrow(ValidationException::class, $message);
})->with([
    ['short', 'Use at least 8 characters.'],
    [str_repeat('a', 129), 'Use at most 128 characters.'],
    ['Azad.Karim', "Don't use your username"],
    ['cs2024001', "Don't use your username"],
    ['9647501234567', "Don't use your username"],
    ['Password1', 'Many people use this password'],
    ['١٢٣٤٥٦٧٨', 'Many people use this password'],
    ['red river stone', 'differs from the current one'],
]);

it('remembers earlier passwords when the university wants that', function (): void {
    config()->set('kani.accounts.password_history', 2);
    $user = reachable();
    $set = resolve(SetPassword::class);

    foreach (['first river stone', 'second river stone', 'third river stone', 'fourth river stone'] as $password) {
        $set->handle($user, $password);
    }

    expect(PasswordHistory::query()->count())->toBe(2)
        ->and(fn () => $set->handle($user, 'third river stone'))->toThrow(ValidationException::class, "You've used this password before");

    $set->handle($user, 'first river stone');
});

it('writes the emails in the language of the reader', function (AccountMessage $kind, string $locale, string $direction): void {
    $mail = new AccountMail($kind, 'Azad Karim', $kind === AccountMessage::PasswordChanged ? null : 'https://kani.test/link')->locale($locale);

    $mail->assertHasSubject(__("users.mail.{$kind->value}.subject", ['university' => config()->string('kani.university.name')], $locale));
    $mail->assertSeeInHtml("dir=\"{$direction}\"", false);
    $mail->assertSeeInText('Azad Karim');

    expect(str_contains($mail->render(), 'https://kani.test/link'))->toBe($kind !== AccountMessage::PasswordChanged);
})->with([
    [AccountMessage::PasswordReset, 'en', 'ltr'],
    [AccountMessage::Activation, 'ckb', 'rtl'],
    [AccountMessage::PasswordChanged, 'kmr-Arab', 'rtl'],
]);
