<?php

declare(strict_types=1);

use Modules\Core\Data\SyncChange;
use Modules\Core\Data\SyncLoss;
use Modules\Core\Data\SyncProblem;
use Modules\Core\Data\SyncResult;
use Modules\Users\Contracts\SyncsAccounts;
use Modules\Users\Data\SyncedPerson;
use Modules\Users\Enums\AccountSource;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Enums\OrgUnitType;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Models\User;
use Tests\Support\Campus;

function savePeople(SyncedPerson ...$people): SyncResult
{
    return resolve(SyncsAccounts::class)->save(array_values($people));
}

/**
 * @return list<string>
 */
function actionsOf(SyncResult $result): array
{
    return array_map(fn (SyncChange $change): string => $change->action->value, $result->changes);
}

/**
 * @return list<string>
 */
function problemsOf(SyncResult $result): array
{
    return array_map(fn (SyncProblem $problem): string => $problem->code->value, $result->problems);
}

beforeEach(function (): void {
    $this->unit = OrgUnit::factory()->under(Campus::university(), OrgUnitType::College)->createOne(['sis_code' => 'SCI']);
    $this->zana = new SyncedPerson('9', 'زانا', 'Ali', grandfatherName: 'Omar', studentNumber: '٢٠٢٦-٩', email: 'Zana@Example.edu', phone: '0750 123 4567', unitCode: 'sci');
});

it('creates an account without a password', function (): void {
    $result = savePeople($this->zana);
    $user = User::query()->sole();

    expect(actionsOf($result))->toBe(['created'])
        ->and($user->status)->toBe(AccountStatus::Pending)
        ->and($user->password)->toBeNull()
        ->and($user->managed_by)->toBe(AccountSource::Sis)
        ->and($user->sis_person_id)->toBe('9')
        ->and($user->username)->toBe('2026-9')
        ->and($user->student_number)->toBe('2026-9')
        ->and($user->email)->toBe('zana@example.edu')
        ->and($user->phone)->toBe('+9647501234567')
        ->and($user->home_org_unit_id)->toBe($this->unit->id)
        ->and(User::query()->where('name_search', 'like', '%ali%')->exists())->toBeTrue();
});

it('changes nothing the second time', function (): void {
    savePeople($this->zana);
    $before = User::query()->sole()->getAttributes();
    $this->travel(1)->hour();
    $result = savePeople($this->zana);

    expect($result)->toEqual(new SyncResult)
        ->and(User::query()->sole()->getAttributes())->toBe($before);
});

it('follows a new name but never erases what the student system leaves out', function (): void {
    savePeople($this->zana);
    $result = savePeople(new SyncedPerson('9', 'زانا', 'Hassan'));
    $user = User::query()->sole();

    expect(actionsOf($result))->toBe(['updated'])
        ->and($result->changes[0]->before)->toBe(['father_name' => 'Ali'])
        ->and($result->changes[0]->after)->toBe(['father_name' => 'Hassan'])
        ->and($user->grandfather_name)->toBe('Omar')
        ->and($user->student_number)->toBe('2026-9')
        ->and($user->home_org_unit_id)->toBe($this->unit->id)
        ->and(User::query()->where('name_search', 'like', '%hassan%')->exists())->toBeTrue();
});

it('leaves an email address and phone number that the person has chosen', function (): void {
    savePeople($this->zana);
    User::query()->sole()->update(['email' => 'own@example.com', 'phone' => '+9647700000000']);

    expect(savePeople($this->zana)->changes)->toBe([])
        ->and(User::query()->sole()->email)->toBe('own@example.com');
});

it('takes over an account from an import by its number', function (string $column): void {
    $user = User::factory()->createOne([$column => 'A-1', 'managed_by' => AccountSource::MoodleImport]);
    $result = savePeople(new SyncedPerson('1', 'Lana', studentNumber: $column === 'student_number' ? 'A-1' : null, staffNumber: $column === 'staff_number' ? 'A-1' : null));

    expect(actionsOf($result))->toBe(['adopted'])
        ->and($user->refresh()->given_name)->toBe('Lana')
        ->and($user->username)->not->toBe('a-1')
        ->and($user->managed_by)->toBe(AccountSource::Sis)
        ->and($user->status)->toBe(AccountStatus::Active);
})->with(['student_number', 'staff_number']);

it('only links an account that staff manage by hand', function (): void {
    $user = User::factory()->createOne(['student_number' => '2026-9', 'given_name' => 'Zana']);
    $first = savePeople($this->zana);
    $second = savePeople($this->zana);

    expect(actionsOf($first))->toBe(['adopted'])
        ->and(problemsOf($first))->toBe(['manual_account_kept'])
        ->and($first->problems[0]->details['fields'])->toContain('given_name')
        ->and($user->refresh()->given_name)->toBe('Zana')
        ->and($user->sis_person_id)->toBe('9')
        ->and($second->changes)->toBe([])
        ->and(problemsOf($second))->toBe(['manual_account_kept']);
});

it('links a manual account that agrees without a word', function (): void {
    User::factory()->createOne(['student_number' => '55', 'given_name' => 'Lana']);

    expect(problemsOf(savePeople(new SyncedPerson('5', 'Lana', studentNumber: '55'))))->toBe([]);
});

it('leaves out records that can not be an account', function (SyncedPerson $person, string $field): void {
    $result = savePeople($person);

    expect(problemsOf($result))->toBe(['record_invalid'])
        ->and($result->problems[0]->details['field'])->toBe($field)
        ->and(User::query()->count())->toBe(0);
})->with([
    'no name' => [new SyncedPerson('1', ' ', studentNumber: '1'), 'given_name'],
    'a very long name' => [new SyncedPerson('1', 'A', str_repeat('b', 101), studentNumber: '1'), 'father_name'],
    'a strange number' => [new SyncedPerson('1', 'A', studentNumber: '1 #'), 'student_number'],
    'no number' => [new SyncedPerson('1', 'A'), 'username'],
]);

it('reports values that somebody else has', function (): void {
    User::factory()->createOne(['username' => 'n-1']);
    User::factory()->createOne(['email' => 'taken@example.edu']);
    User::factory()->createOne(['student_number' => 'N-3', 'sis_person_id' => 'other']);

    $result = savePeople(
        new SyncedPerson('1', 'A', studentNumber: 'N-1'),
        new SyncedPerson('2', 'B', studentNumber: 'N-2', email: 'taken@example.edu'),
        new SyncedPerson('3', 'C', studentNumber: 'N-3'),
        new SyncedPerson('4', 'D', studentNumber: 'N-3', staffNumber: 'T-4'),
        new SyncedPerson('5', 'E', studentNumber: 'N-5', email: 'not an address', phone: '12'),
        new SyncedPerson('6', 'F', studentNumber: 'N-6', email: str_repeat('a', 255).'@example.edu', unitCode: 'LAW'),
    );

    expect(problemsOf($result))->toBe(['username_taken', 'email_taken', 'number_taken', 'number_taken', 'contact_unusable', 'unit_unknown', 'contact_unusable'])
        ->and(actionsOf($result))->toBe(['created', 'created', 'created', 'created'])
        ->and(User::query()->where('sis_person_id', '4')->sole()->username)->toBe('t-4')
        ->and(User::query()->where('sis_person_id', '2')->sole()->email)->toBeNull();
});

it('makes no account for people who have left already', function (): void {
    expect(savePeople(new SyncedPerson('1', 'A', studentNumber: '11', status: AccountStatus::Archived)))->toEqual(new SyncResult);
});

it('closes accounts and opens them again', function (): void {
    savePeople($this->zana);
    $user = User::query()->sole();
    $gone = new SyncedPerson('9', 'زانا', 'Ali', status: AccountStatus::Archived);
    $accounts = resolve(SyncsAccounts::class);

    $losses = savePeople($gone)->losses;
    expect($losses)->toEqual([new SyncLoss($user->id, '9', 'archived')])
        ->and($user->refresh()->status)->toBe(AccountStatus::Pending);

    expect(actionsOf($accounts->close($losses)))->toBe(['suspended'])
        ->and($user->refresh()->status)->toBe(AccountStatus::Archived)
        ->and($user->status_reason)->toBe('student_system')
        ->and($accounts->countOpen())->toBe(0)
        ->and(savePeople($gone))->toEqual(new SyncResult)
        ->and($accounts->close($losses)->changes)->toBe([]);

    expect(actionsOf(savePeople($this->zana)))->toBe(['reactivated'])
        ->and($user->refresh()->status)->toBe(AccountStatus::Pending)
        ->and($user->status_reason)->toBeNull();
});

it('gives somebody with a password their access back at once', function (): void {
    $user = User::factory()->createOne(['managed_by' => AccountSource::Sis, 'sis_person_id' => '9', 'given_name' => 'A', 'status' => AccountStatus::Suspended, 'status_reason' => 'student_system']);
    savePeople(new SyncedPerson('9', 'A', studentNumber: '9'));

    expect($user->refresh()->status)->toBe(AccountStatus::Active);
});

it('does not open an account that staff have closed', function (): void {
    savePeople($this->zana);
    User::query()->sole()->update(['status' => AccountStatus::Suspended, 'status_reason' => 'Exam fraud']);

    expect(savePeople($this->zana)->changes)->toBe([])
        ->and(User::query()->sole()->status)->toBe(AccountStatus::Suspended);
});

it('never closes an administrator', function (): void {
    $admin = User::factory()->staff(StaffRole::SiteAdmin)->createOne(['managed_by' => AccountSource::Sis, 'sis_person_id' => '1', 'given_name' => 'A']);
    $result = savePeople(new SyncedPerson('1', 'A', staffNumber: 'T1', status: AccountStatus::Suspended));

    expect(problemsOf($result))->toBe(['administrator_kept'])
        ->and($result->losses)->toBe([])
        ->and(resolve(SyncsAccounts::class)->close([new SyncLoss($admin->id, '1', 'suspended')])->changes)->toBe([])
        ->and($admin->refresh()->status)->toBe(AccountStatus::Active);
});

it('does not bring back an account whose personal data was removed', function (): void {
    savePeople($this->zana);
    User::query()->sole()->update(['anonymised_at' => now(), 'given_name' => 'Removed', 'status' => AccountStatus::Archived]);

    expect(problemsOf(savePeople($this->zana)))->toBe(['account_erased'])
        ->and(User::query()->sole()->given_name)->toBe('Removed');
});

it('finds accounts whose people are missing from the list', function (): void {
    savePeople($this->zana, new SyncedPerson('10', 'Lana', studentNumber: '10'));
    $accounts = resolve(SyncsAccounts::class);
    $lana = User::query()->where('sis_person_id', '10')->sole();

    expect($accounts->missing(['9']))->toEqual([new SyncLoss($lana->id, '10', 'suspended')])
        ->and($accounts->ids())->toHaveCount(2)
        ->and($accounts->countOpen())->toBe(2);
});

it('tells staff that the student system closed an account', function (): void {
    savePeople($this->zana);
    $user = User::query()->sole();
    $user->update(['status' => AccountStatus::Suspended, 'status_reason' => User::CLOSED_BY_STUDENT_SYSTEM]);

    $this->actingAs(User::factory()->staff(StaffRole::SiteAdmin)->createOne())
        ->get("/admin/users/{$user->id}")
        ->assertSee(__('users.closed_by_sis'));
});
