<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\Schedule;
use Modules\Communication\Jobs\DeliverNews;
use Modules\Communication\Models\Announcement;
use Modules\Communication\Models\DiscussionThread;
use Modules\Communication\Services\CommunicationNotifications;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberStatus;
use Modules\Notifications\Contracts\ProvidesNotificationTypes;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Models\StaffRoleAssignment;
use Modules\Users\Models\User;
use Tests\Support\Campus;
use Tests\Support\Exam;
use Tests\Support\RecordedNotifications;
use Tests\Support\Talk;

beforeEach(function (): void {
    $this->notifications = RecordedNotifications::start();
    $this->course = Campus::course(['code' => 'CS 301']);
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->assistant = Campus::member($this->course, CourseRole::Assistant);
    $this->student = Campus::member($this->course, CourseRole::Student);
    $this->waiting = ['notified_at' => null];
});

it('tells the readers of a course after a short wait, with the corrected text', function (): void {
    $this->actingAs($this->teacher)->post("/courses/{$this->course->id}/announcements", ['title' => 'Lab moved', 'body' => '<p>To B12.</p>'])->assertSessionHasNoErrors();
    dispatch_sync(new DeliverNews);
    expect($this->notifications->sent)->toBe([]);

    $this->put('/announcements/'.Announcement::query()->sole()->id, ['title' => 'Lab moved', 'body' => '<p>To C3.</p>']);
    $this->travel(5)->minutes();
    dispatch_sync(new DeliverNews);
    dispatch_sync(new DeliverNews);

    expect($this->notifications->types())->toBe(['announcement.posted'])
        ->and($this->notifications->sent[0]['notification'])->params->toBe(['title' => 'CS 301: Lab moved'])->excerpt->toBe('To C3.')->actorId->toBe($this->teacher->id)
        ->and($this->notifications->lastReaders())->toBe([$this->assistant->id, $this->student->id]);
});

it('publishes planned announcements on time and tells people at once', function (): void {
    $this->actingAs($this->teacher)->post("/courses/{$this->course->id}/announcements", [
        'title' => 'Exam', 'body' => '<p>Tomorrow.</p>', 'publish' => 'later', 'publishAt' => Exam::clock(now()->addHour()), 'audience' => 'students',
    ])->assertSessionHasNoErrors();
    dispatch_sync(new DeliverNews);
    expect($this->notifications->sent)->toBe([]);

    $this->travel(1)->hours();
    dispatch_sync(new DeliverNews);

    expect($this->notifications->lastReaders())->toBe([$this->student->id])
        ->and(Announcement::query()->published()->count())->toBe(1);
});

it('does not tell anyone about a deleted announcement', function (): void {
    Talk::announcement($this->teacher, $this->course, [...$this->waiting, 'deleted_at' => now()]);
    dispatch_sync(new DeliverNews);

    expect($this->notifications->sent)->toBe([]);
});

it('tells exactly those who can read it', function (): void {
    $college = OrgUnit::factory()->under(Campus::university())->createOne();
    $department = OrgUnit::factory()->under($college)->createOne();
    $hiddenUnit = OrgUnit::factory()->under($college)->createOne(['is_visible' => false]);
    $inside = Campus::course(['org_unit_id' => $department->id]);
    [$teacher, $student] = [Campus::member($inside, CourseRole::Teacher), Campus::member($inside, CourseRole::Student)];
    Campus::member($inside, CourseRole::Student, ['status' => MemberStatus::Suspended, 'status_reason' => 'staff']);
    Campus::member(Campus::course(['org_unit_id' => $department->id, 'is_visible' => false]), CourseRole::Student);
    Campus::member(Campus::course(['org_unit_id' => $hiddenUnit->id]), CourseRole::Student);
    $dean = User::factory()->createOne();
    StaffRoleAssignment::factory()->createOne(['user_id' => $dean->id, 'role' => StaffRole::OrgManager, 'org_unit_id' => $college->id]);
    $viewer = User::factory()->createOne();
    StaffRoleAssignment::factory()->createOne(['user_id' => $viewer->id, 'role' => StaffRole::OrgViewer, 'org_unit_id' => $department->id]);
    $everyone = User::query()->whereKeyNot($dean->id)->pluck('id')->all();

    $told = function (string $audience, ?int $unitId) use ($dean): array {
        Talk::news($dean, $unitId, [...$this->waiting, 'audience' => $audience, 'is_urgent' => true]);
        dispatch_sync(new DeliverNews);
        $readers = $this->notifications->lastReaders();
        // The other way round, from the reader's side.
        $news = Announcement::query()->latest('id')->firstOrFail()->id;

        foreach (User::query()->whereKeyNot($dean->id)->get() as $user) {
            expect($this->actingAs($user)->get("/announcements/{$news}")->status())->toBe(in_array($user->id, $readers, true) ? 200 : 404);
        }

        return $readers;
    };

    expect($told('everyone', $college->id))->toEqualCanonicalizing([$teacher->id, $student->id, $viewer->id])
        ->and($told('students', $college->id))->toBe([$student->id])
        ->and($told('staff', $college->id))->toEqualCanonicalizing([$teacher->id, $viewer->id])
        ->and($told('everyone', null))->toEqualCanonicalizing($everyone)
        ->and($told('students', null))->toEqualCanonicalizing([$student->id, $this->student->id])
        ->and($told('staff', null))->toEqualCanonicalizing([$teacher->id, $viewer->id, $this->teacher->id, $this->assistant->id])
        ->and($this->notifications->sent[0]['notification'])->type->toBe('announcement.urgent')->params->toBe(['title' => 'Lab moved to room B12']);
});

it('tells teachers about new topics, and followers about replies', function (): void {
    $board = Talk::board($this->course);
    $muted = Campus::member($this->course, CourseRole::Student);
    $this->actingAs($this->student)->post("/discussions/{$board->id}/topics", ['title' => 'Which day?', 'body' => '<p>Sunday?</p>'])->assertSessionHasNoErrors();
    $thread = DiscussionThread::query()->sole();
    $this->travel(5)->minutes();
    dispatch_sync(new DeliverNews);

    expect($this->notifications->types())->toBe(['discussion.topic_started'])
        ->and($this->notifications->lastReaders())->toEqualCanonicalizing([$this->teacher->id, $this->assistant->id])
        ->and($this->notifications->sent[0]['notification'])->params->toBe(['topic' => 'Which day?'])->excerpt->toBe('Sunday?')->contentItemId->toBe($board->id);

    // Whoever writes follows the topic, unless they said no before.
    $this->actingAs($muted)->put("/topics/{$thread->id}/follow", ['followed' => false]);
    $this->post("/topics/{$thread->id}/posts", ['body' => '<p>Monday.</p>']);
    $this->actingAs($this->assistant)->put("/topics/{$thread->id}/follow", ['followed' => true]);
    $this->actingAs($this->teacher)->post("/topics/{$thread->id}/posts", ['body' => '<p>Sunday.</p>']);
    $this->travel(5)->minutes();
    dispatch_sync(new DeliverNews);

    expect($this->notifications->types())->toBe(['discussion.topic_started', 'discussion.reply_posted', 'discussion.reply_posted'])
        ->and($this->notifications->lastReaders())->toEqualCanonicalizing([$this->student->id, $this->assistant->id]);
});

it('stays quiet about posts that are gone', function (): void {
    $board = Talk::board($this->course);
    $thread = Talk::thread($board, $this->student);
    Talk::reply($thread, $this->student, attributes: [...$this->waiting, 'removed_at' => now()]);
    Talk::reply($thread, $this->student, attributes: [...$this->waiting, 'deleted_at' => now()]);
    $gone = Talk::thread($board, $this->student, ['deleted_at' => now()]);
    Talk::reply($gone, $this->student, attributes: $this->waiting);

    dispatch_sync(new DeliverNews);

    expect($this->notifications->sent)->toBe([]);
});

it('says which notifications there are, and whether one still makes sense', function (): void {
    $provider = resolve(CommunicationNotifications::class);
    $thread = Talk::thread(Talk::board($this->course), $this->student);
    $reply = Talk::reply($thread, $this->teacher);
    $announcement = Talk::announcement($this->teacher, $this->course);
    $applies = fn (string $type, int $id): bool => $provider->stillApplies($type, $id, $this->student->id);

    expect(iterator_to_array(app()->tagged(ProvidesNotificationTypes::class)))->toContainEqual($provider)
        ->and($applies('announcement.posted', $announcement->id))->toBeTrue()
        ->and($applies('discussion.reply_posted', $reply->id))->toBeTrue();

    foreach ($provider->types() as $type) {
        foreach (['name', 'title', 'text'] as $part) {
            expect(__("{$type->texts}.{$part}"))->not->toBe("{$type->texts}.{$part}");
        }
    }

    $announcement->update(['deleted_at' => now()]);
    $thread->update(['deleted_at' => now()]);
    expect($applies('announcement.posted', $announcement->id))->toBeFalse()->and($applies('discussion.reply_posted', $reply->id))->toBeFalse();
});

it('looks for news every minute', function (): void {
    $event = collect(resolve(Schedule::class)->events())->first(fn ($event): bool => $event->description === DeliverNews::class);

    expect($event?->expression)->toBe('* * * * *')->and($event?->onOneServer)->toBeTrue();
});
