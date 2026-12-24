<?php

declare(strict_types=1);

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request as PsrRequest;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Modules\Core\Enums\Queue as QueueName;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\CourseMember;
use Modules\Notifications\Actions\NotifyPeople;
use Modules\Notifications\Actions\ReleaseDeliveries;
use Modules\Notifications\Actions\SendDelivery;
use Modules\Notifications\Contracts\Notifier;
use Modules\Notifications\Data\NotificationData;
use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Enums\DeliveryStatus;
use Modules\Notifications\Enums\Reason;
use Modules\Notifications\Jobs\RunNotifyPeople;
use Modules\Notifications\Jobs\RunSendDelivery;
use Modules\Notifications\Models\Delivery;
use Modules\Notifications\Models\Notification;
use Modules\Notifications\Models\NotificationSettings;
use Modules\Notifications\Models\PushSubscription;
use Modules\Notifications\Services\WhatsAppPace;
use Modules\Notifications\Services\WhatsAppStatus;
use Modules\Users\Models\User;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Exception\UnexpectedResponseException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Tests\Support\Campus;
use Tests\Support\Outbox;

beforeEach(function (): void {
    $this->outbox = new Outbox;
});

/**
 * @param  list<User>  $people
 * @param  array<string, mixed>  $data
 */
function notify(string $type, array $people, array $data = []): void
{
    resolve(Notifier::class)->send(new NotificationData(...[
        'type' => $type,
        'key' => 'one',
        'route' => 'settings',
        'params' => ['activity' => 'Midterm', 'course' => 'Databases', 'opens' => '–', 'closes' => '–', 'at' => now()->toImmutable(), 'code' => 'AB12'],
        ...$data,
    ]), array_map(fn (User $user): int => $user->id, $people));
}

/**
 * @return array<string, array{DeliveryStatus, Reason|null}> keyed by channel
 */
function deliveries(): array
{
    return Delivery::query()->orderBy('id')->get()->mapWithKeys(fn (Delivery $row): array => [$row->channel->value => [$row->status, $row->reason]])->all();
}

/**
 * A mail server that fails with this.
 */
function brokenMail(Throwable $error): void
{
    Mail::extend('broken', fn (): AbstractTransport => new class($error) extends AbstractTransport
    {
        public function __construct(private readonly Throwable $error)
        {
            parent::__construct();
        }

        public function __toString(): string
        {
            return 'broken';
        }

        protected function doSend(SentMessage $message): void
        {
            throw $this->error;
        }
    });
    config(['mail.mailers.broken' => ['transport' => 'broken'], 'mail.default' => 'broken']);
}

it('reaches a person in the app, by email, on the phone and on WhatsApp', function (): void {
    $this->outbox->whatsAppWorks()->pushServiceSays(201);
    $person = $this->outbox->person();

    notify('quiz.time_changed', [$person]);

    $notification = Notification::query()->sole();
    $link = route('notifications.open', $notification->id);

    expect($notification->user_id)->toBe($person->id)
        ->and($this->outbox->emails())->toBe(['New time: Midterm'])
        ->and($this->outbox->pushes())->toBe([[
            'title' => 'New time: Midterm',
            'body' => 'Databases. Opens: –. Closes: –. Open it to see all the rules.',
            'url' => $link,
            'tag' => "n{$notification->id}",
            'lang' => 'en',
            'dir' => 'ltr',
        ]])
        ->and($this->outbox->whatsApps())->toBe(["University of Duhok\nNew time: Midterm\nDatabases. Opens: –. Closes: –. Open it to see all the rules.\n{$link}"])
        ->and(deliveries())->toBe(['email' => [DeliveryStatus::Sent, null], 'push' => [DeliveryStatus::Sent, null], 'whatsapp' => [DeliveryStatus::Sent, null]])
        ->and($this->outbox->pushRequests()[0]->getHeaderLine('Urgency'))->toBe('high')
        ->and(PushSubscription::query()->sole()->last_success_at)->not->toBeNull();
});

it('writes to everybody in their own language and time zone', function (): void {
    $this->outbox->pushServiceSays(201);
    $person = $this->outbox->person(['locale' => 'ar', 'timezone' => 'Europe/Berlin']);
    $this->travelTo('2026-12-24 10:00:00');

    notify('quiz.submission_confirmation', [$person]);

    [$mail] = Mail::mailer()->getSymfonyTransport()->messages()->all();

    expect($this->outbox->emails())->toBe(["تم التسليم: \u{2068}Midterm\u{2069}"])
        ->and($mail->getOriginalMessage()->getHtmlBody())->toContain('dir="rtl"', '24/12/2026 11:00', 'فتح في');
});

it('sends the same message only once, however often the work is done again', function (): void {
    $this->outbox->whatsAppWorks()->pushServiceSays(201);
    $person = $this->outbox->person();

    notify('quiz.time_changed', [$person]);
    notify('quiz.time_changed', [$person]);

    foreach (Delivery::query()->pluck('id') as $id) {
        resolve(SendDelivery::class)->handle($id);
    }

    expect(Notification::query()->count())->toBe(1)
        ->and($this->outbox->emails())->toHaveCount(1)
        ->and($this->outbox->pushRequests())->toHaveCount(1)
        ->and($this->outbox->whatsApps())->toHaveCount(1);
});

it('reaches those who were missed when it stopped half way', function (): void {
    $people = [$this->outbox->person(devices: 0), $this->outbox->person(devices: 0)];

    notify('quiz.submission_confirmation', [$people[0]]);
    notify('quiz.submission_confirmation', $people);

    expect(Notification::query()->orderBy('id')->pluck('user_id')->all())->toBe([$people[0]->id, $people[1]->id])
        ->and($this->outbox->emails())->toHaveCount(2);
});

it('goes on with the other ways when one fails', function (): void {
    brokenMail(new UnexpectedResponseException('550 no such user', 550));
    Http::fake(['waha.test/*' => Http::response('no', 400)]);
    $this->outbox->pushServiceSays(201);

    notify('quiz.time_changed', [$this->outbox->person()]);

    expect(deliveries())->toBe([
        'email' => [DeliveryStatus::Failed, Reason::Refused],
        'push' => [DeliveryStatus::Sent, null],
        'whatsapp' => [DeliveryStatus::Failed, Reason::Refused],
    ]);
});

it('says why an email failed, and tries again only when it surely did not leave', function (Throwable $error, DeliveryStatus $status, Reason $reason): void {
    brokenMail($error);

    notify('quiz.submission_confirmation', [$this->outbox->person(devices: 0)]);

    expect(deliveries())->toBe(['email' => [$status, $reason]]);
})->with([
    'refused' => [new UnexpectedResponseException('550', 550), DeliveryStatus::Failed, Reason::Refused],
    'busy' => [new UnexpectedResponseException('451', 451), DeliveryStatus::Deferred, Reason::ProviderError],
    'not reached' => [new TransportException('Connection could not be established with host'), DeliveryStatus::Deferred, Reason::ProviderError],
    'broke in the middle' => [new TransportException('Connection timed out'), DeliveryStatus::Failed, Reason::Unconfirmed],
    'a fault of ours' => [new RuntimeException('Oops'), DeliveryStatus::Failed, Reason::Unconfirmed],
]);

it('sends nothing to an address that was removed while the message waited', function (): void {
    Queue::fake([RunSendDelivery::class]);
    $this->outbox->whatsAppWorks();
    $person = $this->outbox->person(devices: 0);
    notify('quiz.time_changed', [$person]);
    $person->update(['email_verified_at' => null, 'phone_verified_at' => null]);

    foreach (Delivery::query()->pluck('id') as $id) {
        resolve(SendDelivery::class)->handle($id);
    }

    expect(Delivery::query()->whereIn('channel', [Channel::Email, Channel::WhatsApp])->pluck('reason')->unique()->all())->toBe([Reason::NotConfigured])
        ->and($this->outbox->emails())->toBe([])
        ->and($this->outbox->whatsApps())->toBe([]);
});

it('tries three more times, longer apart each time, then stops', function (): void {
    brokenMail(new UnexpectedResponseException('451', 451));
    notify('quiz.submission_confirmation', [$this->outbox->person(devices: 0)]);
    $waits = [];

    while (($delivery = Delivery::query()->sole())->status === DeliveryStatus::Deferred) {
        $waits[] = (int) now()->diffInSeconds($delivery->scheduled_at);
        $this->travelTo($delivery->scheduled_at);
        resolve(ReleaseDeliveries::class)->handle();
    }

    expect($waits)->toBe([60, 300, 1800])
        ->and($delivery->status)->toBe(DeliveryStatus::Failed)
        ->and($delivery->attempts)->toBe(4)
        ->and($delivery->last_error)->toBe('451');
});

it('gives an email the same id on every try, and a button to unsubscribe', function (): void {
    notify('quiz.submission_confirmation', [$person = $this->outbox->person(devices: 0)]);

    [$mail] = Mail::mailer()->getSymfonyTransport()->messages()->all();
    $headers = $mail->getOriginalMessage()->getHeaders();
    $id = Delivery::query()->sole()->id;

    expect($headers->get('Message-ID')->getBodyAsString())->toStartWith("<delivery-{$id}@")
        ->and($headers->get('List-Unsubscribe-Post')->getBodyAsString())->toBe('List-Unsubscribe=One-Click')
        ->and($headers->get('List-Unsubscribe')->getBodyAsString())->toContain("user={$person->id}", 'category=exams', 'signature=');
});

it('has no button to unsubscribe from what the university requires', function (): void {
    notify('quiz.time_changed', [$this->outbox->person(devices: 0, settings: ['whatsapp_opted_in_at' => null])]);

    [$mail] = Mail::mailer()->getSymfonyTransport()->messages()->all();

    expect($mail->getOriginalMessage()->getHeaders()->has('List-Unsubscribe'))->toBeFalse();
});

it('shows a longer text only in the app and in emails', function (): void {
    $this->outbox->whatsAppWorks()->pushServiceSays(201);

    notify('quiz.time_changed', [$this->outbox->person()], ['excerpt' => 'Private words '.str_repeat('x', 400)]);

    [$mail] = Mail::mailer()->getSymfonyTransport()->messages()->all();

    expect($mail->getOriginalMessage()->getTextBody())->toContain('Private words')
        ->and(json_encode($this->outbox->pushes()))->not->toContain('Private')
        ->and($this->outbox->whatsApps()[0])->not->toContain('Private')
        ->and(mb_strlen((string) Notification::query()->sole()->params['_excerpt']))->toBe(301);
});

describe('push', function (): void {
    it('forgets a device that turned push off', function (): void {
        $this->outbox->pushServiceSays(410);

        notify('enrolment.added', [$this->outbox->person()]);

        expect(PushSubscription::query()->count())->toBe(0)
            ->and(Delivery::query()->sole()->reason)->toBe(Reason::SubscriptionGone);
    });

    it('tries again when the push service is busy or not reached', function (int|Throwable $answer): void {
        $this->outbox->pushServiceSays($answer);

        notify('enrolment.added', [$this->outbox->person()]);

        expect(deliveries())->toBe(['push' => [DeliveryStatus::Deferred, Reason::ProviderError]]);
    })->with([429, 503, new ConnectException('gone', new PsrRequest('POST', 'https://fcm.googleapis.com'))]);

    it('stops when the push service refuses', function (): void {
        $this->outbox->pushServiceSays(403);

        notify('enrolment.added', [$this->outbox->person()]);

        expect(deliveries())->toBe(['push' => [DeliveryStatus::Failed, Reason::Refused]]);
    });

    it('goes to every device of a person', function (): void {
        $this->outbox->pushServiceSays(201, 201);

        notify('enrolment.added', [$this->outbox->person(devices: 2)]);

        expect($this->outbox->pushRequests())->toHaveCount(2);
    });

    it('fails for a device that was removed meanwhile', function (): void {
        Queue::fake([RunSendDelivery::class]);
        notify('enrolment.added', [$this->outbox->person()]);
        PushSubscription::query()->delete();

        resolve(SendDelivery::class)->handle(Delivery::query()->sole()->id);

        expect(Delivery::query()->sole()->reason)->toBe(Reason::SubscriptionGone);
    });
});

describe('WhatsApp', function (): void {
    it('says why a message failed, and never repeats one that may have arrived', function (Closure $answer, DeliveryStatus $status, Reason $reason): void {
        Http::fake(['waha.test/*' => $answer]);

        notify('quiz.time_changed', [$this->outbox->person(devices: 0)]);

        $delivery = Delivery::query()->on(Channel::WhatsApp)->sole();
        expect($delivery->status)->toBe($status)->and($delivery->reason)->toBe($reason);
    })->with([
        'too many' => [fn () => Http::response('', 429), DeliveryStatus::Deferred, Reason::ProviderError],
        'broken server' => [fn () => Http::response('', 500), DeliveryStatus::Failed, Reason::Unconfirmed],
        'refused' => [fn () => Http::response('', 422), DeliveryStatus::Failed, Reason::Refused],
        'no connection' => [fn (): never => throw new ConnectionException('refused', 0, new ConnectException('refused', new PsrRequest('POST', '/'), null, ['errno' => 7])), DeliveryStatus::Deferred, Reason::ProviderError],
        'no answer' => [fn (): never => throw new ConnectionException('timeout', 0, new ConnectException('timeout', new PsrRequest('POST', '/'), null, ['errno' => 28])), DeliveryStatus::Failed, Reason::Unconfirmed],
    ]);

    it('finds the id of a message in the answer of every engine', function (mixed $answer, ?string $id): void {
        Http::fake(['waha.test/*' => Http::response($answer)]);

        notify('quiz.time_changed', [$this->outbox->person(devices: 0)]);

        expect(Delivery::query()->on(Channel::WhatsApp)->sole()->provider_message_id)->toBe($id);
    })->with([
        [['id' => ['_serialized' => 'true_964@c.us_3EB0']], '3EB0'],
        [['id' => 'true_964@c.us_3EB1'], '3EB1'],
        [['key' => ['id' => '3EB2']], '3EB2'],
        [['ok' => true], null],
    ]);

    it('stops at the daily limits', function (string $limit): void {
        $this->outbox->whatsAppWorks();
        config([$limit => 1]);
        $person = $this->outbox->person(devices: 0);

        notify('quiz.time_changed', [$person]);
        notify('quiz.time_changed', [$person], ['key' => 'two']);

        expect($this->outbox->whatsApps())->toHaveCount(1)
            ->and(Delivery::query()->on(Channel::WhatsApp)->latest('id')->first()->reason)->toBe(Reason::RateLimited);
    })->with(['notifications.whatsapp.daily_limit', 'notifications.whatsapp.daily_limit_per_person']);

    it('waits some seconds between two messages', function (): void {
        Sleep::fake(syncWithCarbon: true);
        config(['notifications.whatsapp.seconds_between' => 4]);
        $start = now();

        resolve(WhatsAppPace::class)->waitForTurn();
        resolve(WhatsAppPace::class)->waitForTurn();

        expect($start->diffInSeconds(now()))->toBeGreaterThanOrEqual(3)->toBeLessThan(8);
    });

    it('does not send to a person who left WhatsApp while the message waited', function (): void {
        Queue::fake([RunSendDelivery::class]);
        $person = $this->outbox->person(devices: 0);
        notify('quiz.time_changed', [$person]);
        NotificationSettings::query()->change($person->id, ['whatsapp_opted_out_at' => now()]);

        resolve(SendDelivery::class)->handle(Delivery::query()->on(Channel::WhatsApp)->sole()->id);

        expect(Delivery::query()->on(Channel::WhatsApp)->sole()->reason)->toBe(Reason::OptedOut);
    });
});

describe('when WhatsApp is down', function (): void {
    beforeEach(function (): void {
        // Nobody asked for an email or push here, only for WhatsApp.
        DB::table('notification_type_channels')->where('type_key', 'assignment.deadline_changed_earlier')->whereIn('channel', ['email', 'push'])->update(['state' => 'permitted_off']);
        $this->down = function (): void {
            foreach (range(1, 3) as $ignored) {
                resolve(WhatsAppStatus::class)->record(false);
            }
        };
    });

    it('sends a critical message by email and push instead', function (): void {
        ($this->down)();
        $this->outbox->pushServiceSays(201);

        notify('assignment.deadline_changed_earlier', [$this->outbox->person()], ['params' => ['activity' => 'Essay', 'course' => 'Databases', 'due' => now()->toImmutable()]]);

        expect(deliveries())->toBe([
            'whatsapp' => [DeliveryStatus::Skipped, Reason::ChannelUnavailable],
            'email' => [DeliveryStatus::Sent, Reason::Fallback],
            'push' => [DeliveryStatus::Sent, Reason::Fallback],
        ]);
    });

    it('does the same when it breaks while the message waits', function (): void {
        Queue::fake([RunSendDelivery::class]);
        notify('assignment.deadline_changed_earlier', [$this->outbox->person(devices: 0)]);
        ($this->down)();

        resolve(SendDelivery::class)->handle(Delivery::query()->sole()->id);

        expect(deliveries())->toBe(['whatsapp' => [DeliveryStatus::Skipped, Reason::ChannelUnavailable], 'email' => [DeliveryStatus::Pending, Reason::Fallback]]);
    });

    it('leaves it when the message is not critical, or the account is closed', function (): void {
        ($this->down)();
        DB::table('notification_type_channels')->where('type_key', 'assignment.returned')->update(['state' => DB::raw("case channel when 'whatsapp' then 'permitted_on' else 'permitted_off' end")]);
        notify('assignment.returned', [$this->outbox->person()]);

        Queue::fake([RunSendDelivery::class]);
        cache()->flush();
        $person = $this->outbox->person(devices: 0);
        notify('assignment.deadline_changed_earlier', [$person]);
        $person->update(['status' => 'suspended']);
        resolve(SendDelivery::class)->handle(Delivery::query()->latest('id')->first()->id);

        expect(Delivery::query()->pluck('channel')->all())->toBe([Channel::WhatsApp, Channel::WhatsApp])
            ->and(Delivery::query()->latest('id')->first()->reason)->toBe(Reason::NoLongerRelevant);
    });
});

describe('who gets what', function (): void {
    it('leaves out the person who did it, unless the message is for them', function (): void {
        $actor = $this->outbox->person(devices: 0);

        notify('quiz.time_changed', [$actor], ['actorId' => $actor->id]);
        expect(Notification::query()->count())->toBe(0);

        notify('quiz.submission_confirmation', [$actor], ['actorId' => $actor->id]);
        expect(Notification::query()->count())->toBe(1);
    });

    it('sends nothing of a type that the university switched off', function (): void {
        DB::table('notification_types')->where('key', 'quiz.time_changed')->update(['enabled' => false]);

        notify('quiz.time_changed', [$this->outbox->person()]);

        expect(Notification::query()->count())->toBe(0);
    });

    it('uses a channel only when the rule and the person say so', function (string $state, ?bool $choice, bool $isSent): void {
        $person = $this->outbox->person(devices: 0);
        DB::table('notification_type_channels')->where('type_key', 'enrolment.added')->where('channel', 'email')->update(['state' => $state]);

        if ($choice !== null) {
            DB::table('notification_preferences')->insert(['user_id' => $person->id, 'type_key' => 'enrolment.added', 'channel' => 'email', 'enabled' => $choice]);
        }

        notify('enrolment.added', [$person]);

        expect($this->outbox->emails())->toHaveCount($isSent ? 1 : 0);
    })->with([
        ['disallowed', true, false],
        ['forced', false, true],
        ['permitted_on', null, true],
        ['permitted_on', false, false],
        ['permitted_off', null, false],
        ['permitted_off', true, true],
    ]);

    it('keeps a paused person and a muted course quiet, except for what is critical', function (array $settings, bool $mutes): void {
        $course = Campus::course();
        $student = $this->outbox->reachable(Campus::member($course, CourseRole::Student), $settings, devices: 0);

        if ($mutes) {
            DB::table('course_notification_mutes')->insert(['user_id' => $student->id, 'course_id' => $course->id]);
        }

        $this->outbox->whatsAppWorks();
        notify('grades.released', [$student], ['courseId' => $course->id]);
        expect($this->outbox->emails())->toBe([])->and(Notification::query()->sole()->muted)->toBe($mutes);

        notify('quiz.time_changed', [$student], ['courseId' => $course->id]);
        expect($this->outbox->emails())->toHaveCount(1);
    })->with([
        'paused' => [['paused_until' => '2099-01-01'], false],
        'muted' => [[], true],
    ]);

    it('lists a required message that could not be sent', function (): void {
        notify('quiz.time_changed', [$this->outbox->person(['email' => null], ['whatsapp_opted_in_at' => null], devices: 0)]);

        expect(deliveries())->toBe(['email' => [DeliveryStatus::Skipped, Reason::NotConfigured], 'push' => [DeliveryStatus::Skipped, Reason::NotConfigured]]);
    });

    it('leaves out closed accounts, and does nothing for nobody', function (): void {
        notify('quiz.time_changed', [$this->outbox->person(['status' => 'suspended'])]);
        notify('quiz.time_changed', []);

        expect(Notification::query()->count())->toBe(0);
    });

    it('refuses a type that nobody declared', function (): void {
        notify('nobody.knows', [$this->outbox->person()]);
    })->throws(OutOfBoundsException::class);

    it('does not send what is no longer true', function (Closure $change): void {
        Queue::fake([RunSendDelivery::class]);
        $course = Campus::course();
        $student = $this->outbox->reachable(Campus::member($course, CourseRole::Student), devices: 0);
        notify('grades.released', [$student], ['courseId' => $course->id]);
        $change($student);

        resolve(SendDelivery::class)->handle(Delivery::query()->sole()->id);

        expect(Delivery::query()->sole()->reason)->toBe(Reason::NoLongerRelevant)->and($this->outbox->emails())->toBe([]);
    })->with([
        'left the course' => [fn (User $student) => CourseMember::query()->where('user_id', $student->id)->delete()],
        'account closed' => [fn (User $student) => $student->update(['status' => 'suspended'])],
        'type is gone' => [fn () => DB::unprepared("insert into notification_types (key, category, priority) values ('old.type', 'grades', 'normal'); update notifications set type_key = 'old.type'")],
    ]);
});

describe('quiet hours', function (): void {
    beforeEach(function (): void {
        $this->travelTo('2026-12-24 20:30:00');
        $this->quiet = ['quiet_hours_enabled' => true, 'quiet_from' => '23:00', 'quiet_to' => '07:00'];
    });

    it('hold phone messages back until the morning, and emails not', function (): void {
        $person = $this->outbox->person(settings: $this->quiet);

        notify('grades.released', [$person]);

        $push = Delivery::query()->on(Channel::Push)->sole();
        expect($push->reason)->toBe(Reason::QuietHours)
            ->and($push->scheduled_at->toIso8601String())->toBe('2026-12-25T04:00:00+00:00')
            ->and($this->outbox->emails())->toHaveCount(1);

        resolve(ReleaseDeliveries::class)->handle();
        expect($this->outbox->pushRequests())->toBe([]);

        $this->travelTo('2026-12-25 04:00:00');
        $this->outbox->pushServiceSays(201);
        resolve(ReleaseDeliveries::class)->handle();
        expect($this->outbox->pushRequests())->toHaveCount(1);
    });

    it('do not touch the rest of the day', function (string $from, string $to): void {
        $this->outbox->pushServiceSays(201);

        notify('grades.released', [$this->outbox->person(settings: ['quiet_hours_enabled' => true, 'quiet_from' => $from, 'quiet_to' => $to])]);

        expect($this->outbox->pushRequests())->toHaveCount(1);
    })->with([
        'over midnight, before' => ['23:45', '07:00'],
        'over midnight, just ended' => ['23:45', '23:30'],
        'within a day' => ['13:00', '15:00'],
    ]);

    it('do not hold back a new exam time', function (): void {
        $this->outbox->whatsAppWorks()->pushServiceSays(201);

        notify('quiz.time_changed', [$this->outbox->person(settings: $this->quiet)]);

        expect($this->outbox->pushRequests())->toHaveCount(1);
    });

    it('turn many waiting messages into one', function (): void {
        $person = $this->outbox->person(settings: $this->quiet);

        foreach (range(1, 6) as $number) {
            notify('grades.released', [$person], ['key' => "n{$number}"]);
        }

        $this->travelTo('2026-12-25 04:00:00');
        $this->outbox->pushServiceSays(201);
        resolve(ReleaseDeliveries::class)->handle();

        expect(array_column($this->outbox->pushes(), 'title'))->toBe(['New notifications: 6'])
            ->and(Delivery::query()->on(Channel::Push)->where('reason', Reason::Collapsed)->count())->toBe(5);
    });

    it('drop what the person has read meanwhile', function (): void {
        notify('grades.released', [$this->outbox->person(settings: $this->quiet)]);
        Notification::query()->update(['read_at' => now()]);

        $this->travelTo('2026-12-25 04:00:00');
        resolve(ReleaseDeliveries::class)->handle();

        expect(Delivery::query()->on(Channel::Push)->sole()->reason)->toBe(Reason::AlreadyRead);
    });
});

describe('after a crash', function (): void {
    beforeEach(function (): void {
        Queue::fake([RunSendDelivery::class]);
        notify('quiz.time_changed', [$this->outbox->person()]);
    });

    it('queues again what was stored and never sent', function (): void {
        Queue::fake([RunSendDelivery::class]);
        $this->travel(31)->minutes();

        resolve(ReleaseDeliveries::class)->handle();
        Queue::assertPushedTimes(RunSendDelivery::class, 3);

        resolve(ReleaseDeliveries::class)->handle();
        Queue::assertPushedTimes(RunSendDelivery::class, 3);
    });

    it('repeats only push when a worker stopped while sending', function (): void {
        Delivery::query()->update(['status' => DeliveryStatus::Sending]);
        $this->travel(11)->minutes();

        resolve(ReleaseDeliveries::class)->handle();

        expect(deliveries())->toBe([
            'email' => [DeliveryStatus::Failed, Reason::Unconfirmed],
            'push' => [DeliveryStatus::Pending, Reason::ProviderError],
            'whatsapp' => [DeliveryStatus::Failed, Reason::Unconfirmed],
        ]);
    });
});

describe('a course of 3,000 students', function (): void {
    beforeEach(function (): void {
        $this->course = Campus::course();
        $first = Campus::member($this->course, CourseRole::Student);
        $this->outbox->reachable($first, ['whatsapp_opted_in_at' => null], devices: 0);
        DB::statement("insert into users (username, given_name, name_search, email, email_verified_at, status, locale) select 's' || n, 'Student', 's' || n, 's' || n || '@uod.test', now(), 'active', 'en' from generate_series(1, 2999) as n");
        DB::statement("insert into course_members (course_id, user_id, role, status) select ?, id, 'student', 'active' from users where username ~ '^s[0-9]+$' and id <> ?", [$this->course->id, $first->id]);
        $this->ids = CourseMember::query()->where('course_id', $this->course->id)->pluck('user_id')->all();
        $this->notification = new NotificationData('grades.released', 'release:1', 'grades.show', ['course' => $this->course->id], ['course' => 'Databases'], courseId: $this->course->id);
    });

    it('costs the page one trip to Redis and no query', function (): void {
        Queue::fake();
        $this->expectsDatabaseQueryCount(0);

        resolve(Notifier::class)->send($this->notification, $this->ids);

        Queue::assertPushedTimes(RunNotifyPeople::class, 6);
        Queue::assertPushedOn(QueueName::Notifications->value, RunNotifyPeople::class);
    });

    it('stores 500 people with a handful of queries, and sends on queues of their own', function (): void {
        Queue::fake();
        $ids = array_slice($this->ids, 0, 500);
        DB::enableQueryLog();

        resolve(NotifyPeople::class)->handle($this->notification, $ids);

        expect(count(DB::getQueryLog()))->toBeLessThanOrEqual(8)
            ->and(Notification::query()->count())->toBe(500);
        Queue::assertPushedTimes(RunSendDelivery::class, 500);
        Queue::assertPushedOn(QueueName::Deliveries->value, RunSendDelivery::class);
    });

    it('tells everybody once, also when all of it runs twice', function (): void {
        Queue::fake([RunSendDelivery::class]);

        resolve(Notifier::class)->send($this->notification, $this->ids);
        resolve(Notifier::class)->send($this->notification, $this->ids);

        expect(Notification::query()->count())->toBe(3000)
            ->and(Notification::query()->distinct()->count('user_id'))->toBe(3000)
            ->and(Delivery::query()->count())->toBe(3000);
        Queue::assertPushedTimes(RunSendDelivery::class, 3000);
    });
});
