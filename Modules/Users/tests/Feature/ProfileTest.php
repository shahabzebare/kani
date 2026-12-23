<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;
use Modules\Users\Enums\AccountMessage;
use Modules\Users\Events\AccountUpdated;
use Modules\Users\Mail\AccountMail;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Models\User;

beforeEach(function (): void {
    app()->setLocale('en');
    Mail::fake();
});

it('shows the profile', function (): void {
    $unit = OrgUnit::factory()->create(['name' => ['en' => 'University of Duhok']]);
    $user = User::factory()->create(['home_org_unit_id' => $unit->id, 'given_name' => 'Azad', 'father_name' => 'Karim', 'locale' => 'en']);

    $this->actingAs($user)->get('/profile')->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Users::Profile')
        ->where('name', 'Azad Karim')
        ->where('unit', 'University of Duhok')
        ->where('siteTimezone', 'Asia/Baghdad'));
});

it('saves the phone and time zone', function (string $typed, string $stored): void {
    Event::fake([AccountUpdated::class]);
    $user = User::factory()->create(['phone_verified_at' => now()]);

    $this->actingAs($user)->put('/profile', ['phone' => $typed, 'timezone' => 'Europe/Berlin'])->assertRedirect('/profile');

    expect($user->refresh()->phone)->toBe($stored)
        ->and($user->phone_verified_at)->toBeNull()
        ->and($user->timezone)->toBe('Europe/Berlin')
        ->and($user->name_search)->toContain($stored);
    Event::assertDispatched(fn (AccountUpdated $event): bool => $event->changes === ['phone' => [null, $stored]]);

    $this->get('/profile')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('timeZone', 'Europe/Berlin')->where('timeZoneLabel', 'Berlin'));
})->with([
    ['0750 123 4567', '+9647501234567'],
    ['٠٧٥٠١٢٣٤٥٦٧', '+9647501234567'],
    ['750-123-4567', '+9647501234567'],
    ['00964 750 123 4567', '+9647501234567'],
    ['964 750 123 4567', '+9647501234567'],
    ['+49 170 1234567', '+491701234567'],
]);

it('refuses a phone or time zone that can not be right', function (): void {
    $this->actingAs(User::factory()->create());

    $this->put('/profile', ['phone' => '12', 'timezone' => null])->assertSessionHasErrors(['phone' => 'Enter a phone number, such as 0750 123 4567.']);
    $this->put('/profile', ['phone' => null, 'timezone' => 'Mars/Base'])->assertSessionHasErrors('timezone');
    $this->put('/profile', ['phone' => null, 'timezone' => null])->assertSessionHasNoErrors();
});

it('changes the email only after the link to the new address is confirmed', function (): void {
    $user = User::factory()->create(['email' => 'old@example.edu', 'email_verified_at' => now()]);
    $this->actingAs($user);

    $this->post('/profile/email', ['email' => 'new@example.edu', 'currentPassword' => 'password'])->assertRedirect('/profile');
    expect($user->refresh()->email)->toBe('old@example.edu');

    $url = '';
    Mail::assertQueued(function (AccountMail $mail) use (&$url): bool {
        $url = (string) $mail->url;

        return $mail->kind === AccountMessage::EmailChange && $mail->hasTo('new@example.edu');
    });

    $this->get($url)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('Users::ConfirmEmail')->where('email', 'new@example.edu')->where('confirmUrl', $url));
    expect($user->refresh()->email)->toBe('old@example.edu');

    $this->post($url)->assertRedirect('/');
    expect($user->refresh()->email)->toBe('new@example.edu')->and($user->name_search)->toContain('new@example.edu');
    Mail::assertQueued(fn (AccountMail $mail): bool => $mail->kind === AccountMessage::EmailChanged && $mail->hasTo('old@example.edu'));

    $this->post($url)->assertRedirect($url);
    $this->get($url)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('confirmUrl', null));
});

it('confirms the address already on the account', function (): void {
    $user = User::factory()->create(['email' => 'mine@example.edu']);

    $this->actingAs($user)->post('/profile/email', ['email' => 'mine@example.edu', 'currentPassword' => 'password'])->assertSessionHasNoErrors();
    $this->post((string) Mail::queued(AccountMail::class)->sole()->url);

    expect($user->refresh()->email_verified_at)->not->toBeNull();
    Mail::assertQueuedCount(1);
});

it('refuses an address in use, a wrong password and too many links', function (): void {
    User::factory()->create(['email' => 'taken@example.edu']);
    $this->actingAs(User::factory()->create());

    $this->post('/profile/email', ['email' => 'Taken@example.edu', 'currentPassword' => 'password'])->assertSessionHasErrors('email');
    $this->post('/profile/email', ['email' => 'new@example.edu', 'currentPassword' => 'wrong'])->assertSessionHasErrors('currentPassword');

    foreach (range(1, 5) as $ignored) {
        $this->post('/profile/email', ['email' => 'new@example.edu', 'currentPassword' => 'password'])->assertSessionHasNoErrors();
    }

    $this->post('/profile/email', ['email' => 'new@example.edu', 'currentPassword' => 'password'])->assertSessionHasErrors('email');
});

it('keeps the interface preferences on the account', function (): void {
    $user = User::factory()->create(['preferences' => ['theme' => 'dark']]);
    $this->actingAs($user);

    $this->put('/preferences', ['locale' => 'kmr', 'style' => 'modern'])->assertRedirect();

    expect($user->refresh()->preferences)->toEqual(['theme' => 'dark', 'style' => 'modern'])->and($user->locale?->value)->toBe('kmr');

    $this->withCookies(['kani_locale' => 'ar', 'kani_theme' => 'light', 'kani_style' => 'classic'])->get('/')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('locale', 'kmr')->where('appearance.theme', 'dark')->where('appearance.style', 'modern'));
});
