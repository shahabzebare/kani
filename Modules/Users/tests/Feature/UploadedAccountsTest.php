<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Modules\Users\Contracts\UploadsAccounts;
use Modules\Users\Data\AccountNote;
use Modules\Users\Data\AccountPlan;
use Modules\Users\Data\UploadedPerson;
use Modules\Users\Enums\AccountSource;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Enums\OrgUnitStatus;
use Modules\Users\Enums\OrgUnitType;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Enums\UploadAction;
use Modules\Users\Enums\UploadNote;
use Modules\Users\Events\AccountCreated;
use Modules\Users\Events\AccountUpdated;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Models\StaffRoleAssignment;
use Modules\Users\Models\User;

beforeEach(function (): void {
    $this->university = OrgUnit::factory()->create(['name' => ['en' => 'University']]);
    $this->college = OrgUnit::factory()->under($this->university, OrgUnitType::College)->create(['code' => 'SCI', 'name' => ['en' => 'Science']]);
    $this->physics = OrgUnit::factory()->under($this->college)->create(['code' => 'PHY', 'name' => ['en' => 'Physics', 'ar' => 'الفيزياء', 'ckb' => 'فیزیا']]);
    $this->law = OrgUnit::factory()->under($this->university)->create(['code' => 'LAW', 'name' => ['en' => 'Law']]);
    $this->registrar = User::factory()->staff(StaffRole::Registrar)->create();
    $this->manager = User::factory()->staff(StaffRole::OrgManager, $this->college)->create();
    $this->uploads = resolve(UploadsAccounts::class);
});

/**
 * @param  array<string, mixed>  $values
 */
function person(array $values = []): UploadedPerson
{
    return new UploadedPerson(...['studentNumber' => '2024001', 'givenName' => 'ئازاد', 'fatherName' => 'کەریم', 'unit' => 'PHY', ...$values]);
}

/**
 * @param  array<string, mixed>  $values
 */
function check(array $values = [], ?User $staff = null): AccountPlan
{
    return test()->uploads->check([person($values)], ($staff ?? test()->registrar)->id)[0];
}

/**
 * @param  array<string, mixed>  $values
 */
function upload(array $values = [], ?User $staff = null): AccountPlan
{
    $staff ??= test()->registrar;

    return test()->uploads->save([person($values)], [check($values, $staff)->fingerprint], $staff->id)[0];
}

/**
 * @return list<string>
 */
function notes(AccountPlan $plan): array
{
    return array_map(fn (AccountNote $note): string => $note->code->value, $plan->notes);
}

it('checks without changing anything', function (): void {
    $before = User::query()->count();

    expect(check())->action->toBe(UploadAction::Create)->userId->toBeNull()->notes->toBe([])
        ->and(User::query()->count())->toBe($before);
});

it('makes an account without a password that waits to be activated', function (): void {
    Event::fake([AccountCreated::class]);
    $plan = upload([
        'studentNumber' => ' ٢٠٢٤٠٠١ ', 'givenName' => "  ئازاد\u{A0}", 'grandfatherName' => 'عومەر', 'familyNameLatin' => 'Barzani',
        'email' => 'Azad@Example.EDU', 'phone' => '0750 123 4567', 'unit' => ' phy ',
    ]);
    $user = User::query()->findOrFail($plan->userId);

    expect($plan->action)->toBe(UploadAction::Create)
        ->and($user->only(['username', 'student_number', 'staff_number', 'given_name', 'father_name', 'grandfather_name', 'family_name', 'family_name_latin', 'email', 'phone', 'home_org_unit_id', 'password']))->toBe([
            'username' => '2024001', 'student_number' => '2024001', 'staff_number' => null, 'given_name' => 'ئازاد', 'father_name' => 'کەریم', 'grandfather_name' => 'عومەر', 'family_name' => null,
            'family_name_latin' => 'Barzani', 'email' => 'azad@example.edu', 'phone' => '+9647501234567', 'home_org_unit_id' => $this->physics->id, 'password' => null,
        ])
        ->and($user->status)->toBe(AccountStatus::Pending)
        ->and($user->managed_by)->toBe(AccountSource::Csv)
        ->and($user->staffRoles)->toBeEmpty()
        ->and($user->getAttribute('created_by'))->toBe($this->registrar->id)
        ->and(User::query()->matching('Barzani 2024001')->count())->toBe(1);
    Event::assertDispatched(fn (AccountCreated $event): bool => $event->userId === $user->id && $event->actorId === $this->registrar->id);
});

it('changes nothing when the same people come again', function (): void {
    $values = ['email' => 'azad@example.edu', 'phone' => '07501234567', 'staffNumber' => 'T-7'];
    $first = upload($values);
    $count = User::query()->count();

    expect(upload($values))->action->toBe(UploadAction::Unchanged)->userId->toBe($first->userId)->notes->toBe([])
        ->and(User::query()->count())->toBe($count);
});

it('says which people it can not use', function (array $values, UploadNote $note, array $params = []): void {
    OrgUnit::factory()->under($this->law)->create(['code' => 'LAW-PHY', 'name' => ['en' => 'Medical physics']]);
    OrgUnit::factory()->under($this->college)->create(['code' => 'MED', 'name' => ['en' => 'Medical Physics']]);
    OrgUnit::factory()->under($this->college)->create(['code' => 'OLD', 'name' => ['en' => 'Old'], 'status' => OrgUnitStatus::Archived]);
    User::factory()->create(['username' => '2024009', 'home_org_unit_id' => $this->physics->id]);
    User::factory()->create(['username' => 'ali', 'home_org_unit_id' => $this->physics->id]);
    User::factory()->create(['username' => 'zana', 'student_number' => '0077', 'home_org_unit_id' => $this->physics->id]);
    User::factory()->create(['username' => 'erased', 'student_number' => '66', 'anonymised_at' => now(), 'status' => AccountStatus::Archived, 'password' => null, 'home_org_unit_id' => $this->physics->id]);

    $plan = check($values);

    expect($plan->action)->toBe(UploadAction::Error)->and($plan->notes)->toEqual([new AccountNote($note, $params)]);
})->with([
    'no number' => [['studentNumber' => null], UploadNote::NumberMissing],
    'no name' => [['givenName' => null], UploadNote::NameMissing],
    'a number with signs' => [['studentNumber' => '20#1'], UploadNote::ValueInvalid, ['field' => 'student_number']],
    'a name without end' => [['familyName' => str_repeat('a', 101)], UploadNote::ValueInvalid, ['field' => 'family_name']],
    'a username with spaces' => [['username' => 'azad karim'], UploadNote::UsernameInvalid, ['username' => 'azad karim']],
    'a username of somebody without this number' => [['studentNumber' => '2024009'], UploadNote::UsernameTaken, ['username' => '2024009']],
    'the numbers of two people' => [['studentNumber' => '0077', 'username' => 'ali'], UploadNote::TwoAccounts],
    'another number for a known username' => [['username' => 'zana'], UploadNote::NumberDiffers, ['number' => '0077']],
    'zeros that Excel removed' => [['studentNumber' => '77'], UploadNote::ZerosDiffer, ['number' => '0077']],
    'zeros that were missing in Kani' => [['studentNumber' => '066'], UploadNote::ZerosDiffer, ['number' => '66']],
    'an erased person' => [['studentNumber' => '66'], UploadNote::AccountErased],
    'no unit' => [['unit' => null], UploadNote::UnitMissing],
    'an unknown unit' => [['unit' => 'Chemistry'], UploadNote::UnitUnknown, ['unit' => 'Chemistry']],
    'an archived unit' => [['unit' => 'old'], UploadNote::UnitUnknown, ['unit' => 'old']],
    'a name of two units' => [['unit' => 'medical physics'], UploadNote::UnitAmbiguous, ['unit' => 'medical physics']],
    'an unknown unit for a known person' => [['studentNumber' => '0077', 'unit' => 'Chemistry'], UploadNote::UnitUnknown, ['unit' => 'Chemistry']],
]);

it('finds a unit by its name in any language', function (string $unit): void {
    expect(User::query()->findOrFail(upload(['unit' => $unit])->userId)->home_org_unit_id)->toBe($this->physics->id);
})->with(['Physics', 'الفيزياء', 'فيزيا', 'PHY']);

it('uses the default unit for new accounts only', function (): void {
    $known = User::factory()->create(['student_number' => '5', 'given_name' => 'A', 'father_name' => 'B', 'home_org_unit_id' => $this->physics->id]);

    expect(User::query()->findOrFail(upload(['unit' => null, 'defaultUnitId' => $this->law->id])->userId)->home_org_unit_id)->toBe($this->law->id)
        ->and(check(['studentNumber' => '5', 'givenName' => 'A', 'fatherName' => 'B', 'unit' => null, 'defaultUnitId' => $this->law->id])->action)->toBe(UploadAction::Unchanged)
        ->and($known->refresh()->home_org_unit_id)->toBe($this->physics->id);
});

it('makes the account without a contact that can not be used', function (array $values, array $expected): void {
    User::factory()->create(['email' => 'taken@example.edu']);
    $plan = upload($values);

    expect(notes($plan))->toBe($expected)
        ->and(User::query()->findOrFail($plan->userId)->only(['email', 'phone']))->toBe(['email' => null, 'phone' => null]);
})->with([
    [['email' => 'azad@', 'phone' => '12'], ['email_unusable', 'phone_unusable']],
    [['email' => 'TAKEN@example.edu', 'fatherName' => null], ['email_taken', 'father_missing']],
]);

it('updates names and units and fills in what is empty', function (): void {
    Event::fake([AccountUpdated::class]);
    $user = User::factory()->create([
        'username' => 'azad', 'student_number' => '2024001', 'given_name' => 'Azad', 'father_name' => 'کەریم', 'family_name' => 'Old', 'home_org_unit_id' => $this->law->id,
        'phone' => '+9647500000000', 'status' => AccountStatus::Suspended,
    ]);
    $plan = upload(['staffNumber' => 'T-1', 'email' => 'new@example.edu', 'phone' => '07511111111', 'username' => 'azad.k', 'studentNumber' => '2024001', 'familyName' => null]);

    // The username belongs to nobody, so the number decides who this is.
    expect($plan->action)->toBe(UploadAction::Update)
        ->and($plan->changes)->toBe([
            'given_name' => ['Azad', 'ئازاد'], 'staff_number' => [null, 'T-1'], 'email' => [null, 'new@example.edu'],
            'home_org_unit_id' => [(string) $this->law->id, (string) $this->physics->id],
        ])
        ->and(notes($plan))->toBe(['contact_kept', 'username_kept', 'account_closed'])
        ->and($user->refresh()->only(['username', 'given_name', 'family_name', 'staff_number', 'email', 'phone', 'home_org_unit_id']))->toBe([
            'username' => 'azad', 'given_name' => 'ئازاد', 'family_name' => 'Old', 'staff_number' => 'T-1', 'email' => 'new@example.edu', 'phone' => '+9647500000000', 'home_org_unit_id' => $this->physics->id,
        ])
        ->and($user->status)->toBe(AccountStatus::Suspended)
        ->and($user->managed_by)->toBe(AccountSource::Manual)
        ->and(User::query()->matching('ئازاد')->count())->toBe(1);
    Event::assertDispatched(fn (AccountUpdated $event): bool => $event->userId === $user->id && $event->changes === $plan->changes);
});

it('keeps an email that people chose themselves', function (): void {
    User::factory()->create(['student_number' => '2024001', 'given_name' => 'ئازاد', 'father_name' => 'کەریم', 'email' => 'Own@example.edu', 'home_org_unit_id' => $this->physics->id]);

    expect(check(['email' => 'own@example.edu']))->action->toBe(UploadAction::Unchanged)->notes->toBe([])
        ->and(check(['email' => 'other@example.edu'])->notes)->toEqual([new AccountNote(UploadNote::ContactKept, ['fields' => 'email'])]);
});

it('never touches an account of the student system', function (): void {
    $user = User::factory()->create(['student_number' => '2024001', 'managed_by' => AccountSource::Sis, 'sis_person_id' => 'P1', 'home_org_unit_id' => $this->law->id]);
    $before = $user->getAttributes();

    expect(notes(upload(['email' => 'new@example.edu'])))->toBe(['from_student_system'])
        ->and($user->refresh()->getAttributes())->toBe($before);
});

it('keeps the manager of a unit in their unit', function (): void {
    $elsewhere = User::factory()->create(['student_number' => '1', 'home_org_unit_id' => $this->law->id]);
    $nowhere = User::factory()->create(['student_number' => '2']);

    expect(notes(check(['studentNumber' => '1'], $this->manager)))->toBe(['account_not_yours'])
        ->and(check(['studentNumber' => '1'], $this->manager)->userId)->toBeNull()
        ->and(notes(check(['studentNumber' => '2'], $this->manager)))->toBe(['account_not_yours'])
        ->and(notes(check(['unit' => 'LAW'], $this->manager)))->toBe(['unit_not_yours'])
        ->and(notes(check(['unit' => null, 'defaultUnitId' => $this->law->id], $this->manager)))->toBe(['unit_missing'])
        ->and(upload([], $this->manager)->action)->toBe(UploadAction::Create);
});

it('lets nobody change people above them', function (): void {
    $admin = User::factory()->staff(StaffRole::SiteAdmin)->create(['student_number' => '1', 'home_org_unit_id' => $this->physics->id]);
    $viewer = User::factory()->staff(StaffRole::OrgViewer, $this->physics)->create(['student_number' => '2', 'home_org_unit_id' => $this->physics->id]);

    expect(notes(check(['studentNumber' => '1'])))->toBe(['account_not_yours'])
        ->and(notes(check(['studentNumber' => '2'], $this->manager)))->toBe(['account_not_yours'])
        ->and(check(['studentNumber' => '2'])->action)->toBe(UploadAction::Update)
        ->and(check(['studentNumber' => '1'], $admin)->action)->toBe(UploadAction::Update);
});

it('does only what somebody has seen', function (): void {
    $user = User::factory()->create(['student_number' => '1', 'home_org_unit_id' => $this->physics->id]);
    $people = [person(['studentNumber' => '1']), person(['studentNumber' => '2']), person(['studentNumber' => '30'])];
    $seen = array_map(fn (AccountPlan $plan): string => $plan->fingerprint, $this->uploads->check($people, $this->registrar->id));

    $user->update(['given_name' => 'Changed']);
    User::factory()->create(['username' => 'other', 'student_number' => '2', 'home_org_unit_id' => $this->physics->id]);
    $results = $this->uploads->save($people, $seen, $this->registrar->id);

    expect(array_map(notes(...), $results))->toBe([['changed_since'], ['changed_since'], []])
        ->and($user->refresh()->given_name)->toBe('Changed')
        ->and($results[2]->action)->toBe(UploadAction::Create);
});

it('does nothing more for somebody who lost their role', function (): void {
    $seen = check([], $this->manager)->fingerprint;
    StaffRoleAssignment::query()->where('user_id', $this->manager->id)->delete();
    cache()->flush();
    app()->forgetScopedInstances();

    expect(notes(resolve(UploadsAccounts::class)->save([person()], [$seen], $this->manager->id)[0]))->toBe(['changed_since']);
});

it('leaves out an account that somebody made in the same moment', function (): void {
    $same = [person(['username' => 'aa']), person(['username' => 'bb'])];
    $seen = array_map(fn (AccountPlan $plan): string => $plan->fingerprint, $this->uploads->check($same, $this->registrar->id));

    expect(array_map(notes(...), $this->uploads->save($same, $seen, $this->registrar->id)))->toBe([[], ['changed_since']]);
});

it('says what identifies a person', function (): void {
    $keys = $this->uploads->keys(person(['studentNumber' => '٠٠١٢', 'staffNumber' => 'T-1', 'email' => ' A@Example.edu ']));

    expect($keys->numbers)->toBe(['student:12', 'staff:T-1', 'username:12'])->and($keys->email)->toBe('a@example.edu')
        ->and($this->uploads->keys(new UploadedPerson(email: 'x'))->numbers)->toBe([])
        ->and($this->uploads->keys(new UploadedPerson(email: 'x'))->email)->toBeNull()
        ->and($this->uploads->keys(new UploadedPerson(studentNumber: '000'))->numbers)->toBe(['student:0', 'username:0']);
});

it('checks a group of people in a fixed number of queries', function (): void {
    $people = array_map(fn (int $number): UploadedPerson => person(['studentNumber' => (string) (5000 + $number)]), range(1, 200));
    check();

    // Accounts. Nobody was found, so nobody has roles to look up.
    $this->expectsDatabaseQueryCount(1);
    $this->uploads->check($people, $this->registrar->id);
});
