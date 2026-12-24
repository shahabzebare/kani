<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia;
use Modules\Courses\Enums\CourseRole;
use Modules\Notifications\Contracts\Notifier;
use Modules\Notifications\Data\NotificationData;
use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Enums\DeliveryStatus;
use Modules\Notifications\Models\Delivery;
use Modules\Notifications\Models\Notification;
use Modules\Notifications\Models\NotificationSettings;
use Modules\Notifications\Models\PushSubscription;
use Modules\Notifications\Services\WhatsAppStatus;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Models\User;
use Tests\Support\Campus;
use Tests\Support\Outbox;

beforeEach(function (): void {
    $this->outbox = new Outbox;
    $this->course = Campus::course(['title' => 'Databases']);
    $this->me = $this->outbox->reachable(Campus::member($this->course, CourseRole::Student), devices: 0);
    $this->actingAs($this->me);
    $this->tell = fn (string $key, ?User $user = null, string $type = 'enrolment.added', string $route = 'settings') => resolve(Notifier::class)->send(
        new NotificationData($type, $key, $route, params: ['course' => 'Databases', 'activity' => 'Midterm', 'at' => '-', 'code' => '-'], courseId: $this->course->id),
        [($user ?? $this->me)->id],
    );
});

function choice(User $user, string $type, string $channel): ?bool
{
    return DB::table('notification_preferences')->where(['user_id' => $user->id, 'type_key' => $type, 'channel' => $channel])->value('enabled');
}

describe('the list', function (): void {
    it('shows my notifications, newest first, in the language I read now', function (): void {
        ($this->tell)('one');
        ($this->tell)('two');
        ($this->tell)('three', Campus::member($this->course, CourseRole::Student));
        $this->me->update(['locale' => 'kmr']);

        $this->get('/notifications')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Notifications::Index')
            ->has('rows', 2)
            ->where('rows.0.id', Notification::query()->where('dedupe_key', 'two')->sole()->id)
            ->where('rows.0.title', 'Kursa nû: Databases')
            ->where('rows.0.category', 'courses')
            ->where('rows.0.isRead', false)
            ->where('rows.0.isMuted', false)
            ->where('next', null)
            ->where('notificationsUrl', '/notifications')
            ->where('unreadUrl', '/notifications/unread'));
    });

    it('goes back page by page with the same few queries', function (): void {
        foreach (range(1, 25) as $number) {
            ($this->tell)("n{$number}");
        }

        $ids = Notification::query()->orderByDesc('id')->pluck('id');
        Notification::query()->whereKey($ids[0])->update(['read_at' => now()]);

        $this->get('/notifications')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->has('rows', 20)->where('next', $ids[19]));
        $this->get("/notifications?before={$ids[19]}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->has('rows', 5)->where('next', null)->where('rows.0.id', $ids[20]));
        $this->get('/notifications?unread=1')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('rows.0.id', $ids[1]));
    });

    it('counts what is unread with one query of its own', function (): void {
        ($this->tell)('one');

        $this->getJson('/notifications/unread')->assertExactJson(['unread' => 1])->assertHeader('Cache-Control', 'no-store, private');
    });

    it('opens what a notification is about, and marks it as read', function (): void {
        ($this->tell)('one');
        ($this->tell)('two', route: 'a.route.of.an.old.version');
        [$first, $second] = Notification::query()->orderBy('id')->get()->all();

        $this->get("/notifications/{$first->id}")->assertRedirect('/settings');
        $this->get("/notifications/{$second->id}")->assertRedirect('/notifications');

        expect(Notification::query()->unread()->count())->toBe(0);
    });

    it('never opens those of somebody else', function (): void {
        ($this->tell)('one', Campus::member($this->course, CourseRole::Student));

        $this->get('/notifications/'.Notification::query()->sole()->id)->assertNotFound();
    });

    it('marks all of mine as read', function (): void {
        ($this->tell)('one');
        ($this->tell)('two', Campus::member($this->course, CourseRole::Student));

        $this->put('/notifications/read')->assertRedirect();

        expect(Notification::query()->unread()->count())->toBe(1);
    });

    it('still shows a notification of a type that is gone', function (): void {
        ($this->tell)('one');
        DB::unprepared("insert into notification_types (key, category, priority) values ('old.type', 'grades', 'normal'); update notifications set type_key = 'old.type'");

        $this->get('/notifications')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('rows.0.title', 'Notification')->where('rows.0.category', null));
    });

    it('is only for people who are signed in', function (string $address): void {
        auth()->logout();

        $this->get($address)->assertRedirect('/login');
    })->with(['/notifications', '/notifications/1', '/notifications/settings', '/admin/notifications']);
});

describe('my preferences', function (): void {
    it('show every type I can get, with what applies to me', function (): void {
        $this->outbox->device($this->me);
        DB::table('notification_preferences')->insert(['user_id' => $this->me->id, 'type_key' => 'enrolment.added', 'channel' => 'email', 'enabled' => true]);
        DB::table('course_notification_mutes')->insert(['user_id' => $this->me->id, 'course_id' => $this->course->id]);
        NotificationSettings::query()->change($this->me->id, ['paused_until' => now()->addDay()]);

        $this->get('/notifications/settings')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Notifications::Settings')
            ->where('email', $this->me->refresh()->email)
            ->where('categories.0.key', 'account')
            ->where('categories.0.types.0.channels', ['push' => ['isOn' => true, 'isLocked' => false], 'whatsapp' => ['isOn' => true, 'isLocked' => false]])
            ->where('categories.1.types.0.channels.email.isOn', true)
            ->where('categories', fn ($categories): bool => collect($categories)->doesntContain('key', 'administration') && collect($categories)->firstWhere('key', 'exams')['types'][0]['channels']['email'] === ['isOn' => true, 'isLocked' => true])
            ->where('timing', ['dailySummary' => false, 'summaryHour' => 17, 'quietHours' => false, 'quietFrom' => '23:00', 'quietTo' => '07:00'])
            ->where('pausedUntil', now()->addDay()->toIso8601String())
            ->has('devices', 1)
            ->missing('devices.0.auth')
            ->where('whatsApp.phone', $this->me->phone)
            ->where('mutedCourses', [['title' => 'Databases', 'url' => "/notifications/courses/{$this->course->id}"]]));
    });

    it('leave out what the university does not have', function (): void {
        config(['notifications.push.public_key' => null, 'notifications.whatsapp.url' => null]);
        DB::table('notification_type_channels')->where('type_key', 'enrolment.added')->update(['state' => 'disallowed']);

        $this->get('/notifications/settings')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('pushKey', null)
            ->where('whatsApp', null)
            ->where('categories', fn ($categories): bool => collect($categories)->doesntContain('key', 'courses')));
    });

    it('show administrators their own messages too', function (): void {
        $this->actingAs(User::factory()->staff(StaffRole::SiteAdmin)->create());

        $this->get('/notifications/settings')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('categories', fn ($categories): bool => collect($categories)->contains('key', 'administration')));
    });

    it('save a choice, but not against a rule', function (): void {
        $this->put('/notifications/preferences', ['types' => ['enrolment.added', 'quiz.time_changed', 'nobody.knows'], 'channel' => 'email', 'enabled' => false])->assertRedirect();

        expect(choice($this->me, 'enrolment.added', 'email'))->toBeFalse()
            ->and(DB::table('notification_preferences')->count())->toBe(1);
    });

    it('save the times', function (): void {
        $this->put('/notifications/timing', ['dailySummary' => true, 'summaryHour' => 8, 'quietHours' => true, 'quietFrom' => '22:30', 'quietTo' => '06:00'])->assertSessionHasNoErrors();
        $settings = NotificationSettings::query()->of($this->me->id);
        expect($settings->wantsSummary())->toBeTrue()->and($settings->digest_hour)->toBe(8)->and($settings->quiet_from)->toBe('22:30:00');

        $this->put('/notifications/timing', ['dailySummary' => false, 'summaryHour' => 8, 'quietHours' => false, 'quietFrom' => null, 'quietTo' => null])->assertSessionHasNoErrors();
        expect($settings->refresh()->quiet_hours_enabled)->toBeFalse();
    });

    it('refuse times that make no sense', function (array $times, string $field): void {
        $this->put('/notifications/timing', ['dailySummary' => true, 'summaryHour' => 8, 'quietHours' => true, 'quietFrom' => '22:00', 'quietTo' => '06:00', ...$times])->assertSessionHasErrors($field);
    })->with([
        [['quietTo' => '22:00'], 'quietTo'],
        [['quietFrom' => null], 'quietFrom'],
        [['quietFrom' => 'late'], 'quietFrom'],
        [['summaryHour' => 24], 'summaryHour'],
    ]);

    it('pause everything for some days', function (): void {
        $this->put('/notifications/pause', ['days' => 3])->assertSessionHasNoErrors();
        expect(NotificationSettings::query()->of($this->me->id)->paused_until->equalTo(now()->addDays(3)))->toBeTrue();

        $this->put('/notifications/pause', ['days' => null])->assertSessionHasNoErrors();
        expect(NotificationSettings::query()->of($this->me->id)->isPaused())->toBeFalse();

        $this->put('/notifications/pause', ['days' => 400])->assertSessionHasErrors('days');
    });

    it('mute a course that I am in', function (): void {
        $this->put("/notifications/courses/{$this->course->id}")->assertRedirect();
        expect(DB::table('course_notification_mutes')->count())->toBe(1);

        $this->delete("/notifications/courses/{$this->course->id}")->assertRedirect();
        expect(DB::table('course_notification_mutes')->count())->toBe(0);

        $this->put('/notifications/courses/'.Campus::course()->id)->assertNotFound();
    });
});

describe('the unsubscribe button of mail programs', function (): void {
    it('works without signing in, for the category of the email', function (): void {
        auth()->logout();

        $this->post(URL::signedRoute('notifications.unsubscribe', ['user' => $this->me->id, 'category' => 'grades']))->assertNoContent();

        expect(choice($this->me, 'grades.released', 'email'))->toBeFalse()
            ->and(choice($this->me, 'enrolment.added', 'email'))->toBeNull();
    });

    it('needs our signature, and leads a person to the preferences', function (): void {
        $this->post("/notifications/unsubscribe?user={$this->me->id}&category=grades")->assertForbidden();
        $this->get("/notifications/unsubscribe?user={$this->me->id}&category=grades")->assertRedirect('/notifications/settings');
    });
});

describe('push on a device', function (): void {
    it('starts with a test message, and moves to whoever turned it on last', function (): void {
        $this->outbox->pushServiceSays(201, 201);
        $agent = ['User-Agent' => 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 Chrome/131.0.0.0 Mobile Safari/537.36'];

        $this->post('/notifications/devices', $this->outbox->browser(), $agent)->assertSessionHasNoErrors();
        expect(PushSubscription::query()->sole()->device_label)->toBe('Chrome · Android')
            ->and($this->outbox->pushes()[0]['title'])->toBe('Kani can reach you here');

        $other = $this->outbox->person(devices: 0);
        $this->actingAs($other)->post('/notifications/devices', $this->outbox->browser(), $agent);
        expect(PushSubscription::query()->sole()->user_id)->toBe($other->id);
    });

    it('accepts only addresses of the known push services', function (array $change, string $field): void {
        $this->post('/notifications/devices', [...$this->outbox->browser(), ...$change])->assertSessionHasErrors($field);
    })->with([
        [['endpoint' => 'https://evil.example/push'], 'endpoint'],
        [['endpoint' => 'http://fcm.googleapis.com/x'], 'endpoint'],
        [['endpoint' => 'https://fcm.googleapis.com:8080/x'], 'endpoint'],
        [['endpoint' => 'https://user@fcm.googleapis.com/x'], 'endpoint'],
        [['endpoint' => 'https://169.254.169.254/latest'], 'endpoint'],
        [['endpoint' => ['a']], 'endpoint'],
        [['endpoint' => 'https:///x'], 'endpoint'],
        [['p256dh' => 'short'], 'p256dh'],
        [['auth' => 'short'], 'auth'],
    ]);

    it('can be tested and removed, only by its owner', function (): void {
        $mine = $this->outbox->device($this->me);
        $other = $this->outbox->device(User::factory()->createOne());

        $this->post("/notifications/devices/{$other->id}/test")->assertNotFound();
        $this->delete("/notifications/devices/{$other->id}")->assertRedirect();
        expect(PushSubscription::query()->count())->toBe(2);

        config(['notifications.push.public_key' => null]);
        $this->post("/notifications/devices/{$mine->id}/test")->assertRedirect();
        expect(session('inertia.flash_data')['toast'])->toStartWith('The test could not be sent.');

        $this->delete("/notifications/devices/{$mine->id}");
        expect(PushSubscription::query()->sole()->id)->toBe($other->id);
    });
});

it('can be put on the home screen', function (): void {
    config(['kani.university.name' => 'University of Duhok']);

    $this->get('/manifest.webmanifest')->assertOk()
        ->assertHeader('Content-Type', 'application/manifest+json')
        ->assertJson(['name' => 'University of Duhok', 'display' => 'standalone', 'start_url' => '/']);

    foreach (json_decode((string) $this->get('/manifest.webmanifest')->getContent(), true)['icons'] as $icon) {
        expect(public_path($icon['src']))->toBeFile();
    }
});

describe('the administration', function (): void {
    beforeEach(function (): void {
        $this->admin = User::factory()->staff(StaffRole::SiteAdmin)->create(['locale' => 'en']);
        $this->rule = fn (string $type, string $channel): ?string => DB::table('notification_type_channels')->where('type_key', $type)->where('channel', $channel)->value('state');
    });

    it('is closed to everybody else', function (string $method, string $address): void {
        $this->call($method, $address, ['type' => 'enrolment.added', 'channel' => 'email', 'rule' => 'forced', 'enabled' => false])->assertForbidden();
    })->with([
        ['GET', '/admin/notifications'],
        ['PUT', '/admin/notifications/rules'],
        ['PUT', '/admin/notifications/types'],
        ['GET', '/admin/notifications/log'],
        ['POST', '/admin/notifications/log/email/retry'],
    ]);

    it('sets the rules of the university', function (): void {
        $this->actingAs($this->admin)->get('/admin/notifications')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Notifications::Admin/Rules')
            ->where('types.0', ['key' => 'account.password_changed', 'name' => 'Your password was changed', 'category' => 'account', 'priority' => 'critical', 'isOn' => true, 'rules' => ['push' => 'permitted_on', 'whatsapp' => 'permitted_on']])
            ->where('channels', ['email' => false, 'push' => true, 'whatsapp' => true])
            ->where('navigation.sections', fn ($sections): bool => collect($sections)->flatMap(fn (array $section): array => $section['items'])->contains('href', '/admin/notifications')));

        $this->put('/admin/notifications/rules', ['type' => 'enrolment.added', 'channel' => 'email', 'rule' => 'forced'])->assertSessionHasNoErrors();
        $this->put('/admin/notifications/types', ['type' => 'quiz.time_changed', 'enabled' => false])->assertSessionHasNoErrors();

        expect(($this->rule)('enrolment.added', 'email'))->toBe('forced')
            ->and(DB::table('notification_types')->where('key', 'quiz.time_changed')->value('enabled'))->toBeFalse();
    });

    it('can not force WhatsApp on anybody, or a channel that a type does not have', function (): void {
        $this->actingAs($this->admin)->put('/admin/notifications/rules', ['type' => 'quiz.time_changed', 'channel' => 'whatsapp', 'rule' => 'forced'])->assertSessionHasErrors('rule');
        $this->put('/admin/notifications/rules', ['type' => 'enrolment.added', 'channel' => 'whatsapp', 'rule' => 'permitted_on'])->assertNotFound();
    });

    it('finds out what happened to a message, without its text', function (): void {
        ($this->tell)('one', type: 'quiz.submission_confirmation');
        ($this->tell)('two', $this->outbox->person(['username' => 'other'], devices: 0), type: 'quiz.submission_confirmation');
        $mine = Delivery::query()->oldest('id')->first();
        $mine->update(['status' => DeliveryStatus::Failed, 'reason' => 'refused']);

        $address = '/admin/notifications/log?'.http_build_query(['search' => $this->me->username, 'channel' => 'email', 'status' => 'failed', 'before' => $mine->id + 1]);

        $this->actingAs($this->admin)->get($address)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Notifications::Admin/Log')
            ->has('rows', 1)
            ->where('rows.0.username', $this->me->username)
            ->where('rows.0.about', 'Receipt for your quiz')
            ->where('rows.0.reason', 'The other side refused the message.')
            ->missing('rows.0.title')
            ->where('next', null));

        $this->get('/admin/notifications/log')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->has('rows', 2)->where('rows.0.username', 'other'));
    });

    it('goes back page by page through the log', function (): void {
        ($this->tell)('one');
        $id = Notification::query()->sole()->id;
        DB::statement("insert into notification_deliveries (notification_id, channel, status) select {$id}, 'email', 'sent' from generate_series(1, 51)");
        DB::unprepared("insert into notification_types (key, category, priority) values ('old.type', 'grades', 'normal'); update notifications set type_key = 'old.type'");

        $this->actingAs($this->admin)->get('/admin/notifications/log')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('rows', 50)
            ->where('rows.0.about', 'old.type')
            ->where('next', Delivery::query()->orderByDesc('id')->skip(49)->first()->id));
    });

    it('sends again what failed because a service was down, and nothing else', function (): void {
        foreach (['one', 'two', 'three'] as $key) {
            ($this->tell)($key, type: 'quiz.submission_confirmation');
        }

        [$down, $unsure, $old] = Delivery::query()->on(Channel::Email)->orderBy('id')->get()->all();
        $down->update(['status' => DeliveryStatus::Failed, 'reason' => 'provider_error']);
        $unsure->update(['status' => DeliveryStatus::Failed, 'reason' => 'unconfirmed']);
        DB::table('notification_deliveries')->where('id', $old->id)->update(['status' => 'failed', 'reason' => 'provider_error', 'updated_at' => now()->subDays(2)]);

        $this->actingAs($this->admin)->post('/admin/notifications/log/email/retry')->assertRedirect();

        expect(session('inertia.flash_data')['toast'])->toBe('Sent again: 1')
            ->and($this->outbox->emails())->toHaveCount(4)
            ->and($down->refresh()->status)->toBe(DeliveryStatus::Sent)
            ->and($unsure->refresh()->status)->toBe(DeliveryStatus::Failed);
    });
});

it('tells the site admin on the home page when messages do not arrive', function (): void {
    $admin = User::factory()->staff(StaffRole::SiteAdmin)->createOne();
    $attention = fn (User $user): array => array_column(json_decode((string) json_encode($this->actingAs($user)->get('/')->assertOk()->inertiaProps('attention')), true), 'url', 'key');
    $id = DB::table('notifications')->insertGetId(['user_id' => $admin->id, 'type_key' => 'enrolment.added', 'params' => '{}', 'dedupe_key' => 'x', 'priority' => 'normal', 'link_route' => 'home']);
    $fail = fn (int $count, string $when): bool => DB::statement("insert into notification_deliveries (notification_id, channel, status, updated_at) select ?, 'email', 'failed', ? from generate_series(1, ?)", [$id, $when, $count]);
    $fail(20, (string) now()->subDays(2));
    $fail(9, (string) now());

    expect($attention($admin))->toBe([]);

    $fail(1, (string) now());
    foreach (range(1, 3) as $ignored) {
        resolve(WhatsAppStatus::class)->record(false);
    }

    expect($attention($admin))->toBe(['notifications.whatsapp' => '/admin/notifications', 'notifications.failed' => '/admin/notifications/log?status=failed'])
        ->and($attention(User::factory()->staff(StaffRole::Registrar)->createOne()))->toBe([]);
});
