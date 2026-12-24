<?php

declare(strict_types=1);

use Illuminate\Testing\TestResponse;
use Modules\Communication\Contracts\LatestAnnouncements;
use Modules\Communication\Enums\AnnouncementStatus;
use Modules\Communication\Models\Announcement;
use Modules\Communication\Models\AnnouncementRead;
use Modules\Communication\Models\AnnouncementRevision;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\CourseMember;
use Modules\Files\Models\File;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Models\StaffRoleAssignment;
use Modules\Users\Models\User;
use Tests\Support\Campus;
use Tests\Support\Coursework;
use Tests\Support\Exam;
use Tests\Support\Talk;

beforeEach(function (): void {
    $this->university = Campus::university();
    $this->college = OrgUnit::factory()->under($this->university)->createOne();
    $this->department = OrgUnit::factory()->under($this->college)->createOne();
    $this->other = OrgUnit::factory()->under($this->university)->createOne();
    $this->course = Campus::course(['code' => 'CS 301', 'org_unit_id' => $this->department->id]);
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->assistant = Campus::member($this->course, CourseRole::Assistant);
    $this->student = Campus::member($this->course, CourseRole::Student);

    $this->staff = function (StaffRole $role, ?OrgUnit $unit = null): User {
        $user = User::factory()->createOne();
        StaffRoleAssignment::factory()->createOne(['user_id' => $user->id, 'role' => $role, 'org_unit_id' => $unit?->id]);

        return $user;
    };
    $this->write = fn (User $author, array $form = [], string $to = ''): TestResponse => $this->actingAs($author)
        ->from('/back')
        ->post($to === '' ? "/courses/{$this->course->id}/announcements" : $to, ['title' => 'Lab moved', 'body' => '<p>To <b>B12</b>.</p><p>From today.</p>', ...$form]);
    // The titles that a person finds on their page of announcements.
    $this->feed = fn (User $reader): array => array_column($this->actingAs($reader)->get('/announcements')->assertOk()->inertiaProps('announcements'), 'title');
});

it('publishes in a course, with files that its readers can open', function (): void {
    $file = Coursework::upload($this->teacher, 'rooms.pdf');
    ($this->write)($this->teacher, ['fileIds' => [$file], 'body' => '<p>To <b>B12</b>.</p><script>x()</script><p>From today.</p>'])->assertSessionHasNoErrors();

    $saved = Announcement::query()->sole();
    expect($saved->status)->toBe(AnnouncementStatus::Published)
        ->and($saved->body_html)->not->toContain('script')
        ->and($saved->body_text)->toBe('To B12. From today.')
        ->and($saved->notify_at?->equalTo(now()->addMinutes(5)))->toBeTrue()
        ->and(AnnouncementRead::query()->count())->toBe(0);

    $this->actingAs($this->student)->get("/announcements/{$saved->id}")->assertOk()->assertInertia(fn ($page) => $page
        ->component('Communication::Announcement')
        ->where('announcement.title', 'Lab moved')
        ->where('course.code', 'CS 301')
        ->where('files.0.name', 'rooms.pdf')
        ->where('pinnedUntil', null)
        ->where('manage', null));
    expect($this->get("/files/{$file}")->status())->not->toBe(404);

    $stranger = User::factory()->createOne();
    $this->actingAs($stranger)->get("/announcements/{$saved->id}")->assertNotFound();
    $this->get("/files/{$file}")->assertNotFound();
    $this->get('/announcements/999999')->assertNotFound();
});

it('counts who has read it, once for each person', function (): void {
    $saved = Talk::announcement($this->teacher, $this->course);

    $this->actingAs($this->student)->get("/announcements/{$saved->id}", ['Purpose' => 'prefetch']);
    expect(AnnouncementRead::query()->count())->toBe(0);
    $this->get("/courses/{$this->course->id}/announcements")->assertInertia(fn ($page) => $page->where('announcements.0.isRead', false));

    $this->get("/announcements/{$saved->id}");
    $this->get("/announcements/{$saved->id}");
    $this->get("/courses/{$this->course->id}/announcements")->assertInertia(fn ($page) => $page->where('announcements.0.isRead', true));

    $this->actingAs($this->teacher)->get("/announcements/{$saved->id}")->assertInertia(fn ($page) => $page->where('manage.readBy', 1));
});

it('refuses what nobody could read', function (array $form, string $field): void {
    ($this->write)($this->teacher, $form)->assertRedirect('/back')->assertSessionHasErrors($field);

    expect(Announcement::query()->count())->toBe(0);
})->with([
    'no title' => [['title' => ''], 'title'],
    'an empty text' => [['body' => '<p> </p>'], 'body'],
    'far too long' => [['body' => '<p>'.str_repeat('word ', 5000).'</p>'], 'body'],
    'a planned time without a time' => [['publish' => 'later'], 'publishAt'],
    'a planned time that is over' => [['publish' => 'later', 'publishAt' => '2020-01-01T08:00'], 'publishAt'],
]);

it('takes a few files that are not too big', function (): void {
    $files = array_map(fn (): string => Coursework::upload($this->teacher), range(1, 6));
    ($this->write)($this->teacher, ['fileIds' => $files])->assertSessionHasErrors(['fileIds' => __('communication.files.too_many', ['max' => '5'])]);

    config(['communication.max_file_bytes' => 1]);
    $big = Coursework::upload($this->teacher, 'big.pdf');
    File::query()->findOrFail($big)->blob()->update(['size_bytes' => 2048]);
    ($this->write)($this->teacher, ['fileIds' => [$big]])->assertSessionHasErrors('fileIds');
});

it('keeps drafts and planned ones from readers until their time', function (): void {
    ($this->write)($this->teacher, ['title' => 'Draft', 'publish' => 'draft']);
    ($this->write)($this->teacher, ['title' => 'Planned', 'publish' => 'later', 'publishAt' => Exam::clock(now()->addHour())])->assertSessionHasNoErrors();
    ($this->write)($this->assistant, ['title' => 'Of the assistant', 'publish' => 'draft']);
    $planned = Announcement::query()->where('title', 'Planned')->sole();
    expect($planned->publish_at?->equalTo(now()->addHour()->startOfMinute()))->toBeTrue();

    $titles = fn (User $user): array => array_column($this->actingAs($user)->get("/courses/{$this->course->id}/announcements")->assertOk()->inertiaProps('notPublished'), 'title');
    expect($titles($this->teacher))->toBe(['Of the assistant', 'Planned', 'Draft'])
        ->and($titles($this->assistant))->toBe(['Of the assistant'])
        ->and($titles($this->student))->toBe([]);

    $this->actingAs($this->student)->get("/announcements/{$planned->id}")->assertNotFound();
    $this->actingAs($this->teacher)->get("/announcements/{$planned->id}/edit")->assertInertia(fn ($page) => $page
        ->where('values.publish', 'later')
        ->where('values.publishAt', Exam::clock(now()->addHour()))
        ->where('status', 'scheduled'));

    // Everything may still change.
    $this->put("/announcements/{$planned->id}", ['title' => 'Now', 'body' => '<p>Go.</p>', 'audience' => 'staff', 'publish' => 'now'])->assertSessionHasNoErrors();
    expect($planned->refresh()->only('title', 'status', 'publish_at'))->toBe(['title' => 'Now', 'status' => AnnouncementStatus::Published, 'publish_at' => null])
        ->and(AnnouncementRevision::query()->count())->toBe(0);
    $this->actingAs($this->student)->get("/announcements/{$planned->id}")->assertNotFound();
    $this->actingAs($this->assistant)->get("/announcements/{$planned->id}")->assertOk();
});

it('changes only the text once it is published, and keeps what it said', function (): void {
    ($this->write)($this->teacher, ['fileIds' => [Coursework::upload($this->teacher)]]);
    $saved = Announcement::query()->sole();
    $same = ['title' => 'Lab moved', 'body' => '<p>To <b>B12</b>.</p><p>From today.</p>'];

    $this->put("/announcements/{$saved->id}", [...$same, 'pinnedUntil' => now()->addDays(3)->toDateString(), 'audience' => 'staff', 'publish' => 'draft', 'isUrgent' => true])->assertSessionHasNoErrors();
    expect($saved->refresh()->isPinned())->toBeTrue()
        ->and($saved->edited_at)->toBeNull()
        ->and($saved->audience->value)->toBe('everyone')
        ->and($saved->is_urgent)->toBeFalse()
        ->and($saved->status)->toBe(AnnouncementStatus::Published)
        ->and(File::query()->count())->toBe(0);

    $this->put("/announcements/{$saved->id}", ['title' => 'Lab moved to C3', 'body' => '<p>Sorry.</p>'])->assertSessionHasNoErrors();
    expect($saved->refresh()->edited_at)->not->toBeNull()
        ->and($saved->pinned_until)->toBeNull()
        ->and(AnnouncementRevision::query()->sole()->title)->toBe('Lab moved')
        ->and($this->get("/announcements/{$saved->id}")->inertiaProps('announcement.title'))->toBe('Lab moved to C3');
});

it('lets authors change their own, and teachers every one of their course', function (): void {
    $ofTeacher = Talk::announcement($this->teacher, $this->course);
    $ofAssistant = Talk::announcement($this->assistant, $this->course);

    $this->actingAs($this->assistant)->get("/announcements/{$ofTeacher->id}/edit")->assertForbidden();
    $this->delete("/announcements/{$ofTeacher->id}")->assertForbidden();
    $this->get("/announcements/{$ofAssistant->id}/edit")->assertOk();
    $this->actingAs($this->student)->get("/announcements/{$ofAssistant->id}/edit")->assertForbidden();
    $this->get("/courses/{$this->course->id}/announcements/create")->assertForbidden();
    ($this->write)($this->student)->assertForbidden();

    $this->actingAs($this->teacher)->get("/courses/{$this->course->id}/announcements/create")->assertInertia(fn ($page) => $page->where('status', null)->where('units', []));
    $this->delete("/announcements/{$ofAssistant->id}")->assertRedirect("/courses/{$this->course->id}/announcements");
    $this->get("/announcements/{$ofAssistant->id}")->assertNotFound();
    expect($ofAssistant->refresh()->only('deleted_by'))->toBe(['deleted_by' => $this->teacher->id]);
});

it('keeps "Urgent" rare, so that it still means something', function (): void {
    ($this->write)($this->assistant, ['isUrgent' => true])->assertSessionHasErrors(['isUrgent' => __('announcements.form.urgent_teachers')]);

    foreach (range(1, 3) as $ignored) {
        ($this->write)($this->teacher, ['isUrgent' => true])->assertSessionHasNoErrors();
    }

    expect(Announcement::query()->latest('id')->first()?->notify_at?->equalTo(now()))->toBeTrue();
    ($this->write)($this->teacher, ['isUrgent' => true])->assertSessionHasErrors(['isUrgent' => __('announcements.form.urgent_limit', ['limit' => '3'])]);
    // A draft tells nobody, so it doesn't count yet.
    ($this->write)($this->teacher, ['isUrgent' => true, 'publish' => 'draft'])->assertSessionHasNoErrors();

    $this->travel(8)->days();
    ($this->write)($this->teacher, ['isUrgent' => true])->assertSessionHasNoErrors();
});

it('shows new and pinned announcements at the top of the course', function (): void {
    Talk::announcement($this->teacher, $this->course, ['title' => 'Long ago', 'published_at' => now()->subDays(20)]);
    Talk::announcement($this->teacher, $this->course, ['title' => 'Staff meeting', 'audience' => 'staff']);
    $new = Talk::announcement($this->teacher, $this->course, ['title' => 'New']);
    Talk::announcement($this->teacher, $this->course, ['title' => 'Pinned', 'published_at' => now()->subDays(30), 'pinned_until' => now()->addDay(), 'is_urgent' => true]);
    $notices = fn (): array => array_column($this->get("/courses/{$this->course->id}")->assertOk()->inertiaProps('notices'), 'isUrgent', 'title');

    $this->actingAs($this->student);
    expect($notices())->toBe(['Pinned' => true, 'New' => false]);
    $this->get("/announcements/{$new->id}");
    expect($notices())->toBe(['Pinned' => true]);

    $this->actingAs($this->teacher)->get("/courses/{$this->course->id}?mode=edit")->assertInertia(fn ($page) => $page->where('notices', []));
});

it('announces to a unit with everything below it, or to the whole university', function (): void {
    $dean = ($this->staff)(StaffRole::OrgManager, $this->college);
    $registrar = ($this->staff)(StaffRole::Registrar);
    $elsewhere = Campus::member(Campus::course(['org_unit_id' => $this->other->id]), CourseRole::Student);
    $nobody = User::factory()->createOne();

    ($this->write)($dean, ['title' => 'College', 'orgUnitId' => $this->college->id], '/announcements')->assertSessionHasNoErrors();
    ($this->write)($dean, ['title' => 'College students', 'orgUnitId' => $this->college->id, 'audience' => 'students'], '/announcements');
    ($this->write)($dean, ['title' => 'College staff', 'orgUnitId' => $this->college->id, 'audience' => 'staff'], '/announcements');
    ($this->write)($registrar, ['title' => 'All', 'orgUnitId' => $this->university->id], '/announcements');
    ($this->write)($registrar, ['title' => 'All students', 'orgUnitId' => $this->university->id, 'audience' => 'students'], '/announcements');
    ($this->write)($registrar, ['title' => 'All staff', 'orgUnitId' => $this->university->id, 'audience' => 'staff'], '/announcements');
    Talk::announcement($this->teacher, $this->course, ['title' => 'Course']);

    expect(($this->feed)($this->student))->toBe(['Course', 'All students', 'All', 'College students', 'College'])
        ->and(($this->feed)($this->teacher))->toBe(['Course', 'All staff', 'All', 'College staff', 'College'])
        ->and(($this->feed)($dean))->toBe(['All staff', 'All', 'College staff', 'College students', 'College'])
        ->and(($this->feed)($elsewhere))->toBe(['All students', 'All'])
        ->and(($this->feed)($nobody))->toBe(['All'])
        ->and(($this->feed)($registrar))->toHaveCount(6);

    $college = Announcement::query()->where('title', 'College')->sole()->id;
    $this->actingAs($elsewhere)->get("/announcements/{$college}")->assertNotFound();
    $this->actingAs($this->student)->get("/announcements/{$college}")->assertOk()->assertInertia(fn ($page) => $page->where('course', null)->where('announcement.place', $this->college->refresh()->name[app()->getLocale()] ?? null));
});

it('lets people announce only where they are responsible', function (): void {
    $dean = ($this->staff)(StaffRole::OrgManager, $this->college);

    foreach ([$this->university, $this->other] as $unit) {
        ($this->write)($dean, ['orgUnitId' => $unit->id], '/announcements')->assertForbidden();
    }

    ($this->write)($dean, [], '/announcements')->assertStatus(422);
    $this->get('/announcements/create')->assertOk()->assertInertia(fn ($page) => $page->has('units', 2)->where('allowsUrgent', true));
    $this->actingAs($this->teacher)->get('/announcements/create')->assertForbidden();
    ($this->write)($this->teacher, ['orgUnitId' => $this->college->id], '/announcements')->assertForbidden();

    ($this->write)($dean, ['orgUnitId' => $this->department->id, 'publish' => 'draft'], '/announcements')->assertSessionHasNoErrors();
    $draft = Announcement::query()->sole();
    $this->actingAs($dean)->get('/announcements')->assertInertia(fn ($page) => $page->has('notPublished', 1)->where('createUrl', '/announcements/create'));
    $this->put("/announcements/{$draft->id}", ['title' => 'Wider', 'body' => '<p>Go.</p>', 'orgUnitId' => $this->college->id])->assertSessionHasNoErrors();
    expect($draft->refresh()->org_unit_id)->toBe($this->college->id);
    $this->delete("/announcements/{$draft->id}")->assertRedirect('/announcements');
});

it('shows the whole university as the unit at the top when it is changed', function (): void {
    $news = Talk::news($registrar = ($this->staff)(StaffRole::Registrar), attributes: ['status' => 'draft', 'published_at' => null]);

    $this->actingAs($registrar)->get("/announcements/{$news->id}/edit")->assertInertia(fn ($page) => $page->where('values.orgUnitId', $this->university->id)->where('values.publish', 'now'));
    $this->put("/announcements/{$news->id}", ['title' => 'News', 'body' => '<p>Go.</p>', 'orgUnitId' => $this->university->id])->assertSessionHasNoErrors();

    expect($news->refresh()->only('org_unit_id', 'course_id'))->toBe(['org_unit_id' => null, 'course_id' => null]);
});

it('leaves out courses that a student can no longer or not yet open', function (Closure $close): void {
    Talk::announcement($this->teacher, $this->course);
    $close($this->course, $this->student, $this->department);

    expect(($this->feed)($this->student))->toBe([]);
})->with([
    'hidden course' => [fn ($course) => $course->update(['is_visible' => false])],
    'archived course' => [fn ($course) => $course->update(['archived_at' => now()])],
    'hidden unit' => [fn ($course, $student, $unit) => $unit->update(['is_visible' => false])],
    'membership is over' => [fn ($course, $student) => CourseMember::query()->where('user_id', $student->id)->update(['ends_at' => now()->subDay()])],
]);

it('gives the newest ones to other modules', function (): void {
    foreach (range(1, 4) as $number) {
        Talk::announcement($this->teacher, $this->course, ['title' => "Number {$number}"]);
    }

    $latest = resolve(LatestAnnouncements::class)->latest($this->student->id, 2);

    expect(array_column($latest, 'title'))->toBe(['Number 4', 'Number 3'])->and($latest[0]->place)->toBe('CS 301');
});

it('answers with few queries, however many announcements there are', function (string $path, int $queries): void {
    foreach (range(1, 25) as $ignored) {
        Talk::announcement(Campus::member($this->course, CourseRole::Assistant), $this->course);
        Talk::news($this->teacher, $this->college->id);
    }

    $path = str_replace('{course}', (string) $this->course->id, $path);
    $this->actingAs($this->student)->get($path);

    $this->expectsDatabaseQueryCount($queries);
    $this->get("{$path}?page=2")->assertOk()->assertInertia(fn ($page) => $page->where('pages.page', 2));
})->with([
    // Courses, staff roles, the count, the page and the authors.
    'all' => ['/announcements', 5],
    // The course with the membership, the count, the page and the authors.
    'one course' => ['/courses/{course}/announcements', 4],
]);
