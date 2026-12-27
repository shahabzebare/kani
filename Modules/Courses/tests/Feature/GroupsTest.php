<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Modules\Courses\Contracts\CourseGroups;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Events\GroupMembersChanged;
use Modules\Courses\Models\CourseGroup;
use Modules\Courses\Models\CourseMember;
use Modules\Users\Models\User;
use Tests\Support\Campus;

beforeEach(function (): void {
    $this->course = Campus::course();
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->assistant = Campus::member($this->course, CourseRole::Assistant);
    [$this->azad, $this->berivan, $this->cihan] = [
        Campus::member($this->course, CourseRole::Student),
        Campus::member($this->course, CourseRole::Student),
        Campus::member($this->course, CourseRole::Student),
    ];
    $this->membership = fn (User $user): int => CourseMember::query()->where('user_id', $user->id)->sole()->id;
    $this->inside = fn (CourseGroup $group): array => resolve(CourseGroups::class)->memberIds($group->course_id, $group->id);
    $this->actingAs($this->teacher)->from('/back');
});

it('makes, renames and deletes a group', function (): void {
    $response = $this->post("/courses/{$this->course->id}/groups", ['name' => ' Lab 1 ']);
    $group = CourseGroup::query()->sole();
    $response->assertRedirect("/courses/{$this->course->id}/members?group={$group->id}");
    expect($group->name)->toBe('Lab 1');

    $this->post("/courses/{$this->course->id}/groups", ['name' => 'lab 1'])->assertSessionHasErrors(['name' => __('courses.groups.name_taken')]);
    $this->post("/courses/{$this->course->id}/groups", ['name' => ''])->assertSessionHasErrors('name');
    $this->post("/courses/{$this->course->id}/groups", ['name' => str_repeat('a', 101)])->assertSessionHasErrors('name');

    $other = Campus::group($this->course, 'Lab 2');
    $this->put("/groups/{$other->id}", ['name' => 'LAB 1'])->assertSessionHasErrors('name');
    $this->put("/groups/{$other->id}", ['name' => 'Lab 3'])->assertRedirect('/back');
    expect($other->refresh()->name)->toBe('Lab 3');

    $this->delete("/groups/{$group->id}")->assertRedirect('/back');
    expect(CourseGroup::query()->pluck('name')->all())->toBe(['Lab 3']);
});

it('lists the groups with their students and staff', function (): void {
    Campus::group($this->course, 'Lab 10');
    Campus::group($this->course, 'Lab 2', $this->azad, $this->berivan, $this->assistant);
    CourseMember::query()->where('user_id', $this->berivan->id)->update(['status' => 'suspended', 'status_reason' => 'staff']);
    $page = "/courses/{$this->course->id}/groups";
    $this->get($page)->assertOk();

    // Course, students, staff, their names, groups, and students without one.
    $this->expectsDatabaseQueryCount(6);
    $this->get($page)->assertInertia(fn ($page) => $page
        ->component('Courses::Groups')
        ->where('groups.0.name', 'Lab 2')
        ->where('groups.0.students', 1)
        ->has('groups.0.staff', 1)
        ->where('groups.1.name', 'Lab 10')
        ->where('groups.1.students', 0)
        ->where('withoutGroup', 1)
        ->where('canManage', true));
});

it('puts people of the course into a group, moves them and takes them out', function (): void {
    [$lab1, $lab2] = [Campus::group($this->course, 'Lab 1', $this->azad), Campus::group($this->course, 'Lab 2')];
    $stranger = Campus::member(Campus::course(), CourseRole::Student);
    $ids = array_map($this->membership, [$this->azad, $this->berivan, $this->assistant, $stranger]);

    $this->post("/groups/{$lab1->id}/members", ['memberIds' => $ids])->assertRedirect('/back')->assertInertiaFlash('toast', __('courses.members.added', ['count' => '2']));
    expect(($this->inside)($lab1))->toBe([$this->assistant->id, $this->azad->id, $this->berivan->id]);
    $this->post("/groups/{$lab1->id}/members", ['memberIds' => []])->assertSessionHasErrors('memberIds');

    $this->put("/groups/{$lab1->id}/members/".($this->membership)($this->azad), ['groupId' => $lab2->id])->assertRedirect('/back');
    expect(($this->inside)($lab1))->toBe([$this->assistant->id, $this->berivan->id])->and(($this->inside)($lab2))->toBe([$this->azad->id]);

    $this->delete("/groups/{$lab2->id}/members/".($this->membership)($this->azad))->assertRedirect('/back');
    expect(($this->inside)($lab2))->toBe([]);

    $elsewhere = Campus::group(Campus::course(), 'Lab 1');
    $this->put("/groups/{$lab1->id}/members/".($this->membership)($this->berivan), ['groupId' => $elsewhere->id])->assertNotFound();
});

it('shows the participants of one group, with everyone who could join it', function (): void {
    $lab = Campus::group($this->course, 'Lab 1', $this->azad, $this->teacher);
    Campus::group($this->course, 'Lab 2', $this->azad, $this->berivan);
    $path = "/courses/{$this->course->id}/members?group={$lab->id}";
    $azad = ($this->membership)($this->azad);
    $this->get($path)->assertOk();

    // Course, groups, people of the group, members, two for the page of users, their groups, and the counts.
    $this->expectsDatabaseQueryCount(8);
    $response = $this->get($path);
    $rows = array_column($response->inertiaProps('members'), 'groups', 'id');

    expect($rows)->toHaveCount(2)
        ->and($rows[$azad])->toBe(['Lab 1', 'Lab 2'])
        ->and($response->inertiaProps('counts'))->toBe(['teacher' => 1, 'assistant' => 0, 'student' => 1, 'viewer' => 0])
        ->and($response->inertiaProps('groups.selected'))->toBe($lab->id)
        ->and($response->inertiaProps())->not->toHaveKey('candidates');
});

it('loads the people who could join a group when they are asked for', function (): void {
    $lab = Campus::group($this->course, 'Lab 1', $this->azad);
    Campus::group($this->course, 'Lab 2', $this->berivan);
    $load = fn (string $query): array => $this->get("/courses/{$this->course->id}/members{$query}")->assertOk()
        ->inertiaPage()['props'];
    $version = $this->get("/courses/{$this->course->id}/members")->inertiaPage()['version'];
    $partial = fn (string $query): array => $this->get("/courses/{$this->course->id}/members{$query}", [
        'X-Inertia' => 'true', 'X-Inertia-Version' => (string) $version,
        'X-Inertia-Partial-Component' => 'Courses::Members', 'X-Inertia-Partial-Data' => 'candidates',
    ])->assertOk()->json('props.candidates');

    $found = array_column($partial("?group={$lab->id}"), 'hasGroup', 'id');
    ksort($found);

    expect($load(''))->not->toHaveKey('candidates')
        ->and($found)->toBe([
            ($this->membership)($this->teacher) => false,
            ($this->membership)($this->assistant) => false,
            ($this->membership)($this->berivan) => true,
            ($this->membership)($this->cihan) => false,
        ])
        ->and($partial(''))->toBe([])
        ->and($partial('?group=0'))->toBe([]);

    $this->actingAs($this->assistant);
    expect($partial("?group={$lab->id}"))->toBe([]);
});

it('finds the people without a group', function (): void {
    Campus::group($this->course, 'Lab 1', $this->azad, $this->berivan, $this->teacher, $this->assistant);

    expect(array_column($this->get("/courses/{$this->course->id}/members?group=0")->inertiaProps('members'), 'id'))->toBe([($this->membership)($this->cihan)]);
});

it('shows students their own groups and nothing about the others', function (): void {
    $lab = Campus::group($this->course, 'Lab 1', $this->azad, $this->berivan);
    $other = Campus::group($this->course, 'Lab 2', $this->azad, $this->cihan);
    $this->actingAs($this->berivan);

    $response = $this->get("/courses/{$this->course->id}/members?group={$lab->id}");
    expect(array_column($response->inertiaProps('groups.groups'), 'name'))->toBe(['Lab 1'])
        ->and($response->inertiaProps('members'))->toHaveCount(2)
        ->and(array_column($response->inertiaProps('members'), 'groups'))->toBe([[], []])
        ->and($response->inertiaProps('groupsUrl'))->toBeNull()
        ->and($this->get("/courses/{$this->course->id}/members?group={$other->id}")->inertiaProps('groups.selected'))->toBeNull();

    $this->get("/courses/{$this->course->id}/groups")->assertForbidden();
});

it('leaves changes to people who manage the participants', function (): void {
    $lab = Campus::group($this->course, 'Lab 1', $this->azad);
    $member = ($this->membership)($this->azad);

    foreach ([[$this->assistant, 403], [$this->azad, 403], [User::factory()->createOne(), 404]] as [$person, $status]) {
        $this->actingAs($person)->post("/courses/{$this->course->id}/groups", ['name' => 'Mine'])->assertStatus($status);
        $this->put("/groups/{$lab->id}", ['name' => 'Mine'])->assertStatus($status);
        $this->post("/groups/{$lab->id}/members", ['memberIds' => [$member]])->assertStatus($status);
        $this->put("/groups/{$lab->id}/members/{$member}", ['groupId' => $lab->id])->assertStatus($status);
        $this->delete("/groups/{$lab->id}/members/{$member}")->assertStatus($status);
        $this->delete("/groups/{$lab->id}")->assertStatus($status);
    }

    $this->course->update(['archived_at' => now()]);
    $this->actingAs($this->teacher)->put("/groups/{$lab->id}", ['name' => 'Late'])->assertForbidden();
    $this->get("/courses/{$this->course->id}/groups")->assertInertia(fn ($page) => $page->where('canManage', false));
    $this->actingAs($this->assistant)->get("/courses/{$this->course->id}/groups")->assertOk();
});

it('tells other modules who joined or left a group', function (): void {
    [$lab1, $lab2] = [Campus::group($this->course, 'Lab 1', $this->azad), Campus::group($this->course, 'Lab 2')];
    [$azad, $berivan] = [($this->membership)($this->azad), ($this->membership)($this->berivan)];
    Event::fake([GroupMembersChanged::class]);
    $sent = fn (): array => Event::dispatched(GroupMembersChanged::class)->map(fn (array $call): array => [$call[0]->courseId, $call[0]->groupId, $call[0]->userIds])->all();
    $course = $this->course->id;

    $this->post("/groups/{$lab1->id}/members", ['memberIds' => [$azad, $berivan]]);
    $this->put("/groups/{$lab1->id}/members/{$berivan}", ['groupId' => $lab2->id]);
    $this->delete("/groups/{$lab1->id}");
    $changes = [
        [$course, $lab1->id, [$this->berivan->id]],
        [$course, $lab1->id, [$this->berivan->id]],
        [$course, $lab2->id, [$this->berivan->id]],
        [$course, $lab1->id, [$this->azad->id]],
    ];
    expect($sent())->toBe($changes);

    // Nobody joined or left.
    $this->post("/groups/{$lab2->id}/members", ['memberIds' => [$berivan]]);
    $this->delete("/groups/{$lab2->id}/members/{$azad}");
    $this->delete('/groups/'.Campus::group($this->course, 'Empty')->id);
    expect($sent())->toBe($changes);
});
