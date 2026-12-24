<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Modules\Core\Enums\Locale;
use Modules\Users\Contracts\DeviceNames;
use Modules\Users\Contracts\StaffAccess;
use Modules\Users\Contracts\UserContacts;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Events\AccountUpdated;
use Modules\Users\Models\User;

beforeEach(function (): void {
    $this->contacts = resolve(UserContacts::class);
});

it('gives only confirmed addresses, with one query', function (): void {
    $azad = User::factory()->createOne([
        'given_name' => 'Azad', 'father_name' => null, 'locale' => Locale::English, 'timezone' => 'Europe/Berlin',
        'email' => 'azad@example.edu', 'email_verified_at' => now(), 'phone' => '+9647501234567', 'phone_verified_at' => now(),
    ]);
    $hana = User::factory()->createOne([
        'locale' => null, 'timezone' => null,
        'email' => 'hana@example.edu', 'email_verified_at' => null, 'phone' => '+9647507654321', 'phone_verified_at' => null,
    ]);
    $gone = User::factory()->createOne(['status' => AccountStatus::Suspended]);

    $this->expectsDatabaseQueryCount(1);
    $found = $this->contacts->findMany([$azad->id, $hana->id, $gone->id]);

    expect($this->contacts->findMany([]))->toBe([])
        ->and(array_keys($found))->toEqualCanonicalizing([$azad->id, $hana->id])
        ->and($found[$azad->id])->name->toBe('Azad')->locale->toBe(Locale::English)->timeZone->toBe('Europe/Berlin')
        ->email->toBe('azad@example.edu')->phone->toBe('+9647501234567')
        ->and($found[$hana->id])->locale->value->toBe(config('app.locale'))->timeZone->toBe(config('kani.time_zone'))
        ->email->toBeNull()->phone->toBeNull();
});

it('confirms a phone, which several people may share', function (): void {
    Event::fake([AccountUpdated::class]);
    [$sister, $brother] = User::factory()->count(2)->create()->all();
    $gone = User::factory()->createOne(['phone' => '+9647501234567', 'phone_verified_at' => now(), 'status' => AccountStatus::Suspended]);

    foreach ([$sister, $brother, $sister] as $person) {
        $this->contacts->confirmPhone($person->id, '+9647501234567');
    }

    expect($this->contacts->idsByPhone('+9647501234567'))->toEqualCanonicalizing([$sister->id, $brother->id])->not->toContain($gone->id)
        ->and($sister->refresh()->phone_verified_at)->not->toBeNull();
    Event::assertDispatchedTimes(AccountUpdated::class, 2);
});

it('lists the people with a role once', function (): void {
    $admin = User::factory()->staff(StaffRole::SiteAdmin)->create();
    User::factory()->create();

    expect(resolve(StaffAccess::class)->holdersOf(StaffRole::SiteAdmin))->toBe([$admin->id]);
});

it('names a device', function (string $agent, ?string $name): void {
    expect(resolve(DeviceNames::class)->of($agent))->toBe($name);
})->with([
    ['Mozilla/5.0 (Linux; Android 16) AppleWebKit/537.36 Chrome/143.0 Mobile Safari/537.36', 'Chrome · Android'],
    ['Something on Windows', 'Windows'],
    ['curl/8', null],
]);
