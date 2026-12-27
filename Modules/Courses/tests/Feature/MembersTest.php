<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberStatus;
use Modules\Courses\Events\CourseMembersAdded;
use Modules\Courses\Models\CourseMember;
use Modules\Courses\Models\CourseMemberSource;
use Modules\Users\Contracts\KeepsAccounts;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Models\User;
use Tests\Support\Campus;

beforeEach(function (): void {
    $this->course = Campus::course();
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->student = Campus::member($this->course, CourseRole::Student);
    $this->registrar = User::factory()->staff(StaffRole::Registrar)->createOne();
    $this->actingAs($this->teacher)->from('/back');
});

function member(User $user): CourseMember
{
    return CourseMember::query()->where('user_id', $user->id)->sole();
}

it('lists people with their details for a teacher', function (): void {
    Campus::member($this->course, CourseRole::Student, ['status' => MemberStatus::Suspended, 'status_reason' => 'staff']);

    $this->get("/courses/{$this->course->id}/members")->assertOk();

    // Course, groups, members, two for the page of users, and the counts.
    $this->expectsDatabaseQueryCount(6);
    $this->get("/courses/{$this->course->id}/members")->assertInertia(fn ($page) => $page
        ->component('Courses::Members')
        ->has('members', 3)
        ->where('pages.total', 3)
        ->where('counts', ['teacher' => 1, 'assistant' => 0, 'student' => 1, 'viewer' => 0])
        ->where('showsIdentity', true)
        ->where('roles', ['assistant', 'student', 'viewer']));
});

it('lets staff who may reset passwords activate the new accounts of a course', function (): void {
    $new = Campus::member($this->course, CourseRole::Student);
    $new->update(['status' => 'pending', 'password' => null]);
    Campus::member($this->course, CourseRole::Student, ['status' => MemberStatus::Suspended, 'status_reason' => 'staff'])->update(['status' => 'pending', 'password' => null]);

    expect($this->get("/courses/{$this->course->id}/members")->inertiaProps('activationUrl'))->toBeNull();

    $url = $this->actingAs($this->registrar)->get("/courses/{$this->course->id}/members")->inertiaProps('activationUrl');
    $this->get($url)->assertInertia(fn ($page) => $page->where('included', 1)->where('groupName', "{$this->course->code} · {$this->course->title}"));

    $this->post('/admin/activations', ['group' => 'course', 'groupId' => $this->course->id])->assertRedirect();
    expect(DB::table('activation_people')->pluck('user_id')->all())->toBe([$new->id]);
});

it('shows classmates only names', function (): void {
    Campus::member($this->course, CourseRole::Student, ['status' => MemberStatus::Suspended, 'status_reason' => 'staff']);

    $response = $this->actingAs($this->student)->get("/courses/{$this->course->id}/members?role=student");

    expect($response->inertiaProps('members'))->toHaveCount(1)
        ->and($response->inertiaProps('members.0.username'))->toBeNull()
        ->and($response->inertiaProps('members.0.canManage'))->toBeFalse()
        ->and($response->inertiaProps('roles'))->toBe([]);
});

it('finds people to add', function (): void {
    $new = User::factory()->createOne(['given_name' => 'Zilan', 'username' => 'zilan']);

    $this->getJson("/courses/{$this->course->id}/members/candidates?search=zilan")->assertExactJson([
        ['id' => $new->id, 'name' => "Zilan {$new->father_name}", 'initials' => $this->getJson("/courses/{$this->course->id}/members/candidates?search=zilan")->json('0.initials'), 'detail' => 'zilan', 'isMember' => false],
    ]);
    $this->actingAs($this->student)->getJson("/courses/{$this->course->id}/members/candidates?search=zilan")->assertForbidden();
});

it('adds people once and tells the other modules', function (): void {
    Event::fake([CourseMembersAdded::class]);
    $new = User::factory()->createOne();

    $this->post("/courses/{$this->course->id}/members", ['userIds' => [$new->id, $this->student->id, 999], 'role' => 'assistant'])->assertRedirect('/back');

    expect(member($new)->role)->toBe(CourseRole::Assistant)
        ->and(member($this->student)->role)->toBe(CourseRole::Student);
    Event::assertDispatched(fn (CourseMembersAdded $event): bool => $event->userIds === [$new->id]);

    $this->post("/courses/{$this->course->id}/members", ['userIds' => [999], 'role' => 'student']);
    $this->post("/courses/{$this->course->id}/members", ['userIds' => [$new->id], 'role' => 'student']);
    Event::assertDispatchedTimes(CourseMembersAdded::class, 1);
});

it('changes, suspends and removes a member, and takes them back', function (): void {
    $path = '/members/'.member($this->student)->id;

    $this->put($path, ['role' => 'viewer']);
    $this->put($path, ['isSuspended' => true]);
    expect(member($this->student)->only('role', 'status'))->toBe(['role' => CourseRole::Viewer, 'status' => MemberStatus::Suspended]);
    $this->put($path, ['isSuspended' => false]);
    expect(member($this->student)->status)->toBe(MemberStatus::Active);

    $this->delete($path)->assertRedirect('/back');
    expect(member($this->student)->status)->toBe(MemberStatus::Removed)
        ->and(CourseMemberSource::query()->ofMember(member($this->student)->id)->count())->toBe(0);

    $this->post("/courses/{$this->course->id}/members", ['userIds' => [$this->student->id], 'role' => 'student']);
    expect(member($this->student)->only('role', 'status'))->toBe(['role' => CourseRole::Student, 'status' => MemberStatus::Active]);
});

it('updates the names in the course header at once', function (): void {
    $people = fn (): array => $this->get("/courses/{$this->course->id}")->inertiaProps('people');
    expect($people()['students'])->toBe(1);

    $this->delete('/members/'.member($this->student)->id);
    expect($people()['students'])->toBe(0);

    $this->actingAs($this->registrar)->delete('/members/'.member($this->teacher)->id);
    expect($people()['teachers'])->toBe([]);
});

it('leaves teachers to the registrar', function (): void {
    $colleague = Campus::member($this->course, CourseRole::Teacher);
    $path = '/members/'.member($colleague)->id;

    $this->delete($path)->assertForbidden();
    $this->put('/members/'.member($this->student)->id, ['role' => 'teacher'])->assertForbidden();
    $this->post("/courses/{$this->course->id}/members", ['userIds' => [$this->student->id], 'role' => 'teacher'])->assertForbidden();

    $this->actingAs($this->registrar)->delete($path)->assertRedirect('/back');
});

it('does not remove people the student system added', function (): void {
    CourseMemberSource::factory()->makeOne()->newQuery()->insert(['course_member_id' => member($this->student)->id, 'source' => 'sis', 'source_ref' => 'S-1']);

    $this->delete('/members/'.member($this->student)->id)->assertSessionHasErrors('member');
});

it('keeps accounts with a course history', function (): void {
    $keepers = iterator_to_array(app()->tagged(KeepsAccounts::class));

    expect(array_any($keepers, fn (KeepsAccounts $keeper): bool => $keeper->hasRecordsOf($this->student->id)))->toBeTrue()
        ->and(array_any($keepers, fn (KeepsAccounts $keeper): bool => $keeper->hasRecordsOf(999)))->toBeFalse();
});

it('lets students search classmates by name only, and sends them no contact details', function (): void {
    $zana = User::factory()->createOne([
        'username' => 'zana.ali.1998', 'given_name' => 'زانا', 'given_name_latin' => 'Zana', 'father_name' => 'Ali',
        'student_number' => 'N-77812345', 'staff_number' => 'T-88912345', 'email' => 'reach@mail.test', 'phone' => '+9647501234567',
    ]);
    CourseMember::factory()->createOne(['course_id' => $this->course->id, 'user_id' => $zana->id, 'role' => CourseRole::Student]);
    $found = fn (User $as, string $search): int => count($this->actingAs($as)->get("/courses/{$this->course->id}/members?".http_build_query(['search' => $search]))->inertiaProps('members'));
    $secrets = ['7501234567', 'reach@mail', 'zana.ali.1998', 'N-77812345', 'T-88912345', 'ali 7501234567'];

    foreach ($secrets as $secret) {
        expect($found($this->student, $secret))->toBe(0, $secret)
            ->and($found($this->teacher, $secret))->toBe(1, $secret);
    }

    expect($found($this->student, 'zana ali'))->toBe(1)
        ->and($found($this->student, 'زانا'))->toBe(1);

    $page = json_encode($this->actingAs($this->student)->get("/courses/{$this->course->id}/members")->inertiaProps(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

    expect($page)->toContain('Zana');

    foreach (['7501234567', 'reach@mail.test', 'zana.ali.1998', 'N-77812345', 'T-88912345'] as $secret) {
        expect($page)->not->toContain($secret);
    }
});
