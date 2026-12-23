<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia;
use Modules\Users\Contracts\KeepsAccounts;
use Modules\Users\Enums\AccountAction;
use Modules\Users\Enums\AccountMessage;
use Modules\Users\Enums\AccountSource;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Enums\OrgUnitType;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Events\AccountAnonymised;
use Modules\Users\Events\AccountCreated;
use Modules\Users\Events\AccountDeleted;
use Modules\Users\Events\AccountStatusChanged;
use Modules\Users\Events\AccountUpdated;
use Modules\Users\Mail\AccountMail;
use Modules\Users\Models\AccountToken;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Models\User;
use Modules\Users\Models\UserSession;
use Modules\Users\Services\AccountRules;
use Modules\Users\Services\OrgTree;
use Modules\Users\Services\PasswordHasher;

beforeEach(function (): void {
    app()->setLocale('en');
    Mail::fake();

    $this->university = OrgUnit::factory()->create(['name' => ['en' => 'University']]);
    $this->college = OrgUnit::factory()->under($this->university, OrgUnitType::College)->create(['name' => ['en' => 'Science']]);
    $this->department = OrgUnit::factory()->under($this->college)->create(['name' => ['en' => 'Physics']]);
    $this->other = OrgUnit::factory()->under($this->university)->create(['name' => ['en' => 'Law']]);

    $this->admin = User::factory()->staff(StaffRole::SiteAdmin)->create(['locale' => 'en']);
    $this->registrar = User::factory()->staff(StaffRole::Registrar)->create(['locale' => 'en']);
    $this->manager = User::factory()->staff(StaffRole::OrgManager, $this->college)->create(['locale' => 'en']);
});

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function form(array $changes = []): array
{
    return [
        'givenName' => ' ئازاد ',
        'fatherName' => 'کەریم',
        'studentNumber' => '٢٠٢٤٠٠١',
        'homeOrgUnitId' => test()->department->id,
        'sendsLink' => false,
        ...$changes,
    ];
}

it('lists the accounts somebody may see in a fixed number of queries', function (): void {
    User::factory()->count(3)->create(['home_org_unit_id' => $this->department->id]);
    User::factory()->create(['home_org_unit_id' => $this->other->id]);

    // The reader's roles, the tree, the count, the page and the roles on it. Two write down the reader's activity.
    $this->expectsDatabaseQueryCount(5 + 2);

    $this->actingAs($this->manager)->get('/admin/users')->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Users::Admin/Accounts')
        ->where('total', 3)
        ->has('accounts', 3)
        ->where('accounts.0.unit', 'Physics')
        ->has('units', 2)
        ->where('createUrl', route('admin.users.create'))
        ->where('navigation.sections.0.items', fn ($items): bool => $items->pluck('key')->intersect(['users', 'roles', 'units'])->values()->all() === ['users', 'roles']));
});

it('keeps people without a role out', function (): void {
    $this->actingAs(User::factory()->create());

    foreach (['/admin/users', '/admin/users/create', '/admin/roles', '/admin/units', "/admin/users/{$this->admin->id}", "/admin/users/{$this->admin->id}/access"] as $url) {
        $this->get($url)->assertForbidden();
    }

    $this->post('/admin/users', form())->assertForbidden();
    $this->get('/admin/users/abc')->assertNotFound();
});

it('filters the accounts', function (array $query, array $usernames): void {
    User::query()->whereKeyNot(0)->update(['last_login_at' => now()]);
    $unit = ['home_org_unit_id' => $this->department->id, 'last_login_at' => now()];
    User::factory()->create(['username' => 'student', 'student_number' => '1', 'given_name' => 'ئازاد', ...$unit]);
    User::factory()->create(['username' => 'teacher', 'staff_number' => '2', ...$unit]);
    User::factory()->create(['username' => 'pending', 'status' => AccountStatus::Pending, ...$unit, 'last_login_at' => null]);
    User::factory()->create(['username' => 'suspended', 'status' => AccountStatus::Suspended, ...$unit]);
    User::factory()->create(['username' => 'archived', 'status' => AccountStatus::Archived, ...$unit]);
    User::factory()->create(['username' => 'lawyer', 'student_number' => '3', ...$unit, 'home_org_unit_id' => $this->other->id]);

    if (($query['unit'] ?? null) === 'college') {
        $query['unit'] = $this->college->id;
    }

    $this->actingAs($this->admin)->get('/admin/users?'.http_build_query($query))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('accounts', fn ($accounts): bool => $accounts->pluck('username')->sort()->values()->all() === $usernames));
})->with([
    [['filter' => 'students'], ['lawyer', 'student']],
    [['filter' => 'staff'], ['teacher']],
    [['filter' => 'pending'], ['pending']],
    [['filter' => 'suspended'], ['suspended']],
    [['filter' => 'never_signed_in'], ['pending']],
    [['filter' => 'archived'], ['archived']],
    [['search' => 'ازاد'], ['student']],
    [['unit' => 'college'], ['pending', 'student', 'suspended', 'teacher']],
]);

it('creates an account with a temporary password that is shown once', function (): void {
    Event::fake([AccountCreated::class]);
    $this->actingAs($this->manager);

    $this->get('/admin/users/create')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('Users::Admin/AccountForm')->has('units', 2));
    $response = $this->post('/admin/users', form(['phone' => '0750 123 4567', 'email' => 'Azad@Example.edu']));

    $user = User::query()->latest('id')->firstOrFail();
    $password = session(SessionKey::FLASH_DATA)['temporaryPassword'];

    $response->assertRedirect("/admin/users/{$user->id}");
    expect($user->given_name)->toBe('ئازاد')
        ->and($user->username)->toBe('2024001')
        ->and($user->student_number)->toBe('2024001')
        ->and($user->email)->toBe('azad@example.edu')
        ->and($user->phone)->toBe('+9647501234567')
        ->and($user->name_search)->toContain('2024001')
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->temp_password_expires_at)->toEqual(now()->addDays(7))
        ->and($password)->toMatch('/^[A-HJ-NP-Za-hjkmnp-z2-9]{10}$/')
        ->and(resolve(PasswordHasher::class)->check($password, $user->password))->toBeTrue();
    Event::assertDispatched(fn (AccountCreated $event): bool => $event->userId === $user->id && $event->actorId === $this->manager->id);
});

it('creates an account that is activated by email', function (): void {
    $this->actingAs($this->registrar)->post('/admin/users', form(['sendsLink' => true]))->assertSessionHasErrors('email');
    $this->post('/admin/users', form(['sendsLink' => true, 'email' => 'azad@example.edu', 'locale' => 'ckb']))->assertSessionHasNoErrors();

    $user = User::query()->latest('id')->firstOrFail();

    expect($user->status)->toBe(AccountStatus::Pending)->and($user->password)->toBeNull();
    Mail::assertQueued(fn (AccountMail $mail): bool => $mail->kind === AccountMessage::Activation && $mail->hasTo('azad@example.edu') && $mail->locale === 'ckb');
});

it('checks a new account', function (array $changes, string $field): void {
    User::factory()->create(['username' => 'taken', 'student_number' => '77', 'staff_number' => '88', 'email' => 'taken@example.edu']);

    $this->actingAs($this->manager)->post('/admin/users', form($changes))->assertSessionHasErrors($field);
})->with([
    [['givenName' => ''], 'givenName'],
    [['fatherName' => null], 'fatherName'],
    [['familyNameLatin' => str_repeat('a', 101)], 'familyNameLatin'],
    [['studentNumber' => null], 'username'],
    [['username' => 'ئازاد'], 'username'],
    [['username' => 'Taken'], 'username'],
    [['studentNumber' => '٧٧'], 'studentNumber'],
    [['studentNumber' => 'a b'], 'studentNumber'],
    [['staffNumber' => '88'], 'staffNumber'],
    [['email' => 'TAKEN@example.edu'], 'email'],
    [['email' => 'nothing'], 'email'],
    [['phone' => '1'], 'phone'],
    [['homeOrgUnitId' => 0], 'homeOrgUnitId'],
]);

it('puts a new account only in a unit of the manager', function (): void {
    $this->actingAs($this->manager)->post('/admin/users', form(['homeOrgUnitId' => $this->other->id]))->assertSessionHasErrors('homeOrgUnitId');
    $this->department->update(['status' => 'archived']);
    resolve(OrgTree::class)->forget();
    $this->post('/admin/users', form())->assertSessionHasErrors('homeOrgUnitId');
});

it('shows an account with what may be done to it', function (): void {
    $user = User::factory()->staff(StaffRole::OrgViewer, $this->department)->create([
        'home_org_unit_id' => $this->department->id, 'locked_until' => now()->addMinutes(5), 'last_login_at' => now(),
    ]);
    $user->staffRoles->sole()->update(['assigned_by' => $this->admin->id]);

    $this->actingAs($this->registrar)->get("/admin/users/{$user->id}")->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Users::Admin/Account')
        ->where('account.username', $user->username)
        ->where('account.roles.0.role', 'org_viewer')
        ->where('account.roles.0.unit', 'Physics')
        ->whereNot('account.roles.0.assignedBy', null)
        ->whereNot('account.roles.0.removeUrl', null)
        ->whereNot('account.lockedUntil', null)
        ->where('actions', ['edit', 'reset_password', 'unlock', 'suspend', 'archive'])
        ->where('assignableRoles', ['org_manager', 'org_viewer'])
        ->has('assignableUnits', 4)
        ->where('accessUrl', route('admin.users.access', $user->id)));

    $this->actingAs($this->manager)->get("/admin/users/{$user->id}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('actions', [])->has('assignableUnits', 1)->where('accessUrl', null));
    $this->get('/admin/users/'.User::factory()->create(['home_org_unit_id' => $this->other->id])->id)->assertForbidden();
});

it('knows who manages whom', function (string $actor, string $target, array $expected): void {
    $people = [
        'admin' => $this->admin,
        'registrar' => $this->registrar,
        'manager' => $this->manager,
        'student' => User::factory()->create(['home_org_unit_id' => $this->department->id, 'last_login_at' => now()]),
        'outsider' => User::factory()->create(['home_org_unit_id' => $this->other->id, 'last_login_at' => now()]),
        'other admin' => User::factory()->staff(StaffRole::SiteAdmin)->create(['last_login_at' => now()]),
    ];
    User::query()->whereKeyNot(0)->update(['last_login_at' => now()]);
    $this->actingAs($people[$actor]);

    expect(array_column(resolve(AccountRules::class)->allowed($people[$target]->refresh()), 'value'))->toBe($expected);
})->with([
    ['admin', 'student', ['edit', 'reset_password', 'suspend', 'archive']],
    ['admin', 'registrar', ['edit', 'reset_password', 'suspend', 'archive']],
    ['admin', 'other admin', ['edit', 'reset_password']],
    ['admin', 'admin', ['edit', 'reset_password']],
    ['registrar', 'admin', []],
    ['registrar', 'registrar', []],
    ['registrar', 'manager', ['edit', 'reset_password', 'suspend', 'archive']],
    ['registrar', 'outsider', ['edit', 'reset_password', 'suspend', 'archive']],
    ['manager', 'student', ['edit']],
    ['manager', 'outsider', []],
    ['manager', 'manager', []],
    ['student', 'student', []],
]);

it('changes an account', function (): void {
    Event::fake([AccountUpdated::class]);
    $user = User::factory()->create(['username' => 'azad', 'email' => 'old@example.edu', 'email_verified_at' => now(), 'phone' => '+9647500000000', 'home_org_unit_id' => $this->department->id]);
    AccountToken::query()->create(['user_id' => $user->id, 'purpose' => 'password_reset', 'token_hash' => '\x'.hash('sha256', 'a'), 'expires_at' => now()->addHour()]);

    $this->actingAs($this->manager)->get("/admin/users/{$user->id}/edit")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Users::Admin/AccountForm')->where('account.username', 'azad')->where('isFromSis', false));
    $this->put("/admin/users/{$user->id}", form(['username' => 'azad', 'email' => 'new@example.edu']))->assertRedirect("/admin/users/{$user->id}");

    $user->refresh();
    expect($user->given_name)->toBe('ئازاد')->and($user->email)->toBe('new@example.edu')->and($user->email_verified_at)->toBeNull()
        ->and($user->phone)->toBeNull()->and($user->name_search)->toContain('new@example.edu')
        ->and(AccountToken::query()->count())->toBe(0);
    Mail::assertQueued(fn (AccountMail $mail): bool => $mail->kind === AccountMessage::EmailChanged && $mail->hasTo('old@example.edu'));
    Event::assertDispatched(fn (AccountUpdated $event): bool => $event->changes['email'] === ['old@example.edu', 'new@example.edu'] && ! isset($event->changes['name_search']));

    // Saving again changes nothing, so nothing is announced.
    $this->put("/admin/users/{$user->id}", form(['username' => 'azad', 'email' => 'new@example.edu']))->assertSessionHasNoErrors();
    Event::assertDispatchedTimes(AccountUpdated::class, 1);
});

it('keeps what the student system owns until staff take the account over', function (): void {
    $user = User::factory()->create(['given_name' => 'Azad', 'student_number' => '5', 'managed_by' => AccountSource::Sis, 'home_org_unit_id' => $this->department->id]);
    $this->actingAs($this->registrar);

    $this->put("/admin/users/{$user->id}", form(['username' => 'azad.k', 'homeOrgUnitId' => $this->other->id]))->assertSessionHasNoErrors();
    expect($user->refresh()->given_name)->toBe('Azad')->and($user->student_number)->toBe('5')->and($user->username)->toBe('azad.k')->and($user->home_org_unit_id)->toBe($this->department->id);

    $this->post("/admin/users/{$user->id}/take-over")->assertRedirect();
    $this->put("/admin/users/{$user->id}", form(['username' => 'azad.k']))->assertSessionHasNoErrors();
    expect($user->refresh()->given_name)->toBe('ئازاد')->and($user->managed_by)->toBe(AccountSource::Manual);
});

it('suspends, restores and archives an account', function (): void {
    Event::fake([AccountStatusChanged::class]);
    $user = User::factory()->create(['home_org_unit_id' => $this->department->id]);
    UserSession::query()->insert(['id' => '\x'.hash('sha256', 'a'), 'user_id' => $user->id]);
    $this->actingAs($this->registrar);

    $this->post("/admin/users/{$user->id}/suspend", ['reason' => ''])->assertSessionHasErrors('reason');
    $this->post("/admin/users/{$user->id}/suspend", ['reason' => 'Fees'])->assertRedirect("/admin/users/{$user->id}");
    expect($user->refresh()->status)->toBe(AccountStatus::Suspended)->and($user->status_reason)->toBe('Fees')->and(UserSession::query()->count())->toBe(0);
    Event::assertDispatched(fn (AccountStatusChanged $event): bool => $event->to === AccountStatus::Suspended && $event->reason === 'Fees' && $event->actorId === $this->registrar->id);

    $this->post("/admin/users/{$user->id}/suspend", ['reason' => 'Again'])->assertForbidden();
    $this->post("/admin/users/{$user->id}/restore")->assertRedirect();
    expect($user->refresh()->status)->toBe(AccountStatus::Active)->and($user->status_reason)->toBeNull();

    $this->post("/admin/users/{$user->id}/archive")->assertRedirect();
    expect($user->refresh()->status)->toBe(AccountStatus::Archived);

    $user->update(['password' => null]);
    $this->post("/admin/users/{$user->id}/restore");
    expect($user->refresh()->status)->toBe(AccountStatus::Pending);
});

it('unlocks an account', function (): void {
    $user = User::factory()->create(['locked_until' => now()->addHour()]);

    $this->actingAs($this->registrar)->post("/admin/users/{$user->id}/unlock")->assertRedirect();

    expect($user->refresh()->locked_until)->toBeNull();
});

it('gives a temporary password', function (): void {
    $user = User::factory()->create(['status' => AccountStatus::Pending, 'password' => null]);

    $this->actingAs($this->registrar)->post("/admin/users/{$user->id}/temporary-password")->assertRedirect();

    expect(resolve(PasswordHasher::class)->check(session(SessionKey::FLASH_DATA)['temporaryPassword'], $user->refresh()->password))->toBeTrue()
        ->and($user->status)->toBe(AccountStatus::Active);
});

it('sends a password link', function (array $account, ?AccountMessage $expected): void {
    $user = User::factory()->create($account);

    $response = $this->actingAs($this->registrar)->post("/admin/users/{$user->id}/password-link");

    if (! $expected instanceof AccountMessage) {
        $response->assertSessionHasErrors('email');
        Mail::assertNothingQueued();
    } else {
        $response->assertSessionHasNoErrors();
        Mail::assertQueued(fn (AccountMail $mail): bool => $mail->kind === $expected);
    }
})->with([
    [['email' => 'a@example.edu', 'email_verified_at' => '2026-01-01'], AccountMessage::PasswordReset],
    [['email' => 'a@example.edu', 'status' => 'pending', 'password' => null], AccountMessage::Activation],
    [['email' => 'a@example.edu'], null],
    [[], null],
]);

it('removes the personal data of an archived account', function (bool $keepsNumbers): void {
    config()->set('kani.accounts.keep_numbers_on_anonymise', $keepsNumbers);
    Event::fake([AccountAnonymised::class]);
    $user = User::factory()->staff(StaffRole::OrgViewer, $this->college)->create(['email' => 'a@example.edu', 'student_number' => '9']);
    $this->actingAs($this->admin);

    $this->post("/admin/users/{$user->id}/anonymise")->assertForbidden();
    $user->update(['status' => AccountStatus::Archived]);
    $this->post("/admin/users/{$user->id}/anonymise")->assertRedirect();

    $user->refresh();
    expect($user->given_name)->toBe("Former user {$user->id}")->and($user->email)->toBeNull()->and($user->father_name)->toBeNull()
        ->and($user->password)->toBeNull()->and($user->name_search)->not->toContain('example')
        ->and($user->student_number)->toBe($keepsNumbers ? '9' : null)
        ->and($user->staffRoles)->toBeEmpty();
    Event::assertDispatched(AccountAnonymised::class);
    expect(resolve(AccountRules::class)->allowed($user))->toBe([AccountAction::Delete]);
})->with([true, false]);

it('deletes only accounts without records', function (): void {
    Event::fake([AccountDeleted::class]);
    $user = User::factory()->create();
    $this->actingAs($this->admin);

    $keeper = Mockery::mock(KeepsAccounts::class);
    $keeper->shouldReceive('hasRecordsOf')->with($user->id)->andReturn(true, false);
    $this->app->instance('test.keeper', $keeper);
    $this->app->tag('test.keeper', KeepsAccounts::class);

    $this->delete("/admin/users/{$user->id}")->assertSessionHasErrors('account');
    $this->delete("/admin/users/{$user->id}")->assertRedirect('/admin/users');

    expect(User::query()->find($user->id))->toBeNull();
    Event::assertDispatched(AccountDeleted::class);
});
