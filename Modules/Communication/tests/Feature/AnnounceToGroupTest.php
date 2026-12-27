<?php

declare(strict_types=1);

use Illuminate\Testing\TestResponse;
use Modules\Communication\Enums\Audience;
use Modules\Communication\Jobs\DeliverNews;
use Modules\Communication\Models\Announcement;
use Modules\Courses\Enums\CourseRole;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Models\StaffRoleAssignment;
use Modules\Users\Models\User;
use Tests\Support\Campus;
use Tests\Support\RecordedNotifications;
use Tests\Support\Talk;

beforeEach(function (): void {
    $this->notifications = RecordedNotifications::start();
    $this->course = Campus::course(['code' => 'CS 301']);
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    [$this->assistant, $this->otherAssistant] = [Campus::member($this->course, CourseRole::Assistant), Campus::member($this->course, CourseRole::Assistant)];
    [$this->avin, $this->bawar] = [Campus::member($this->course, CourseRole::Student), Campus::member($this->course, CourseRole::Student)];
    $this->lab = Campus::group($this->course, 'Lab 1', $this->avin, $this->assistant);
    $this->page = "/courses/{$this->course->id}/announcements";
    $this->write = fn (?int $groupId, array $form = []): TestResponse => $this->actingAs($this->teacher)->from('/back')
        ->post($this->page, ['title' => 'Lab moved', 'body' => '<p>To B12.</p>', 'audience' => 'group', 'groupId' => $groupId, ...$form]);
    $this->titles = fn (User $reader, string $path): array => array_column($this->actingAs($reader)->get($path)->assertOk()->inertiaProps('announcements'), 'group');
});

it('reaches the people of one group and nobody else', function (): void {
    ($this->write)($this->lab->id)->assertSessionHasNoErrors();
    $saved = Announcement::query()->sole();
    expect($saved)->audience->toBe(Audience::Group)->group_id->toBe($this->lab->id);

    $this->travel(5)->minutes();
    dispatch_sync(new DeliverNews);
    expect($this->notifications->lastReaders())->toBe([$this->assistant->id, $this->avin->id]);

    foreach ([$this->page, '/announcements'] as $path) {
        expect(($this->titles)($this->avin, $path))->toBe(['Lab 1'])->and(($this->titles)($this->bawar, $path))->toBe([]);
    }

    $notices = fn (User $reader): int => count($this->actingAs($reader)->get("/courses/{$this->course->id}")->inertiaProps('notices'));
    expect($notices($this->avin))->toBe(1)->and($notices($this->bawar))->toBe(0);

    // The staff of the course work together, so they can look it up.
    expect(($this->titles)($this->otherAssistant, $this->page))->toBe(['Lab 1']);
    $this->get("/announcements/{$saved->id}")->assertOk();
    $this->actingAs($this->avin)->get("/announcements/{$saved->id}")->assertOk();
    $this->actingAs($this->bawar)->get("/announcements/{$saved->id}")->assertNotFound();
});

it('takes only a group of the same course', function (): void {
    $elsewhere = Campus::group(Campus::course(), 'Lab 1');

    foreach ([null, 999999, $elsewhere->id] as $groupId) {
        ($this->write)($groupId)->assertSessionHasErrors(['groupId' => __('announcements.form.group_gone')]);
    }

    $registrar = User::factory()->createOne();
    StaffRoleAssignment::factory()->createOne(['user_id' => $registrar->id, 'role' => StaffRole::Registrar, 'org_unit_id' => null]);
    $this->actingAs($registrar)->post('/announcements', ['title' => 'News', 'body' => '<p>Text</p>', 'audience' => 'group', 'groupId' => $this->lab->id, 'orgUnitId' => Campus::university()->id])->assertSessionHasErrors('groupId');
    expect(Announcement::query()->count())->toBe(0);
});

it('offers the groups in the form and keeps the chosen one', function (): void {
    ($this->write)($this->lab->id, ['publish' => 'draft'])->assertSessionHasNoErrors();
    $draft = Announcement::query()->sole();

    $this->get("/announcements/{$draft->id}/edit")->assertInertia(fn ($page) => $page->where('groups.0.name', 'Lab 1')->where('values.audience', 'group')->where('values.groupId', $this->lab->id));
    $this->put("/announcements/{$draft->id}", ['title' => 'Lab moved', 'body' => '<p>To B12.</p>', 'audience' => 'students', 'groupId' => $this->lab->id])->assertSessionHasNoErrors();
    expect($draft->refresh())->audience->toBe(Audience::Students)->group_id->toBeNull();
});

it('leaves an announcement to staff once its group is deleted', function (): void {
    $saved = Talk::announcement($this->teacher, $this->course, ['audience' => 'group', 'group_id' => $this->lab->id, 'notified_at' => null, 'notify_at' => now()]);
    $this->lab->delete();
    dispatch_sync(new DeliverNews);

    expect($this->notifications->lastReaders())->toBe([])
        ->and(($this->titles)($this->avin, $this->page))->toBe([])
        ->and(($this->titles)($this->teacher, $this->page))->toBe([null]);
    $this->put("/announcements/{$saved->id}", ['title' => 'Still here', 'body' => '<p>Text</p>', 'audience' => 'group', 'groupId' => null])->assertSessionHasNoErrors();
    expect($saved->refresh())->title->toBe('Still here')->audience->toBe(Audience::Group);
});
