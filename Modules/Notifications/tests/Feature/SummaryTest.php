<?php

declare(strict_types=1);

use Illuminate\Contracts\Mail\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Modules\Notifications\Actions\QueueSummaries;
use Modules\Notifications\Actions\ReleaseDeliveries;
use Modules\Notifications\Actions\SendSummary;
use Modules\Notifications\Contracts\Notifier;
use Modules\Notifications\Data\NotificationData;
use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Enums\DeliveryStatus;
use Modules\Notifications\Enums\Reason;
use Modules\Notifications\Jobs\RunSendSummary;
use Modules\Notifications\Models\Delivery;
use Modules\Notifications\Models\Notification;
use Modules\Notifications\Models\NotificationSettings;
use Modules\Users\Models\User;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\Support\Outbox;

beforeEach(function (): void {
    $this->travelTo('2026-12-24 09:00:00');
    $this->outbox = new Outbox;
    // 17:00 in Duhok is 14:00 UTC.
    $this->person = $this->outbox->person(settings: ['email_digest' => 'daily', 'digest_hour' => 17], devices: 0);
});

function mark(User $person, string $key, string $course = 'Databases'): void
{
    resolve(Notifier::class)->send(new NotificationData('grades.released', $key, 'settings', params: ['course' => $course]), [$person->id]);
    // The database has its own clock.
    Delivery::query()->update(['created_at' => now()]);
}

it('collects what can wait and sends it at the chosen hour, once', function (): void {
    mark($this->person, 'one');
    mark($this->person, 'two', 'Algorithms');
    resolve(QueueSummaries::class)->handle();
    expect($this->outbox->emails())->toBe([]);

    $this->travelTo('2026-12-24 14:05:00');
    resolve(QueueSummaries::class)->handle();
    resolve(QueueSummaries::class)->handle();

    [$mail] = Mail::mailer()->getSymfonyTransport()->messages()->all();
    expect($this->outbox->emails())->toBe(['Your summary: 2 new'])
        ->and($mail->getOriginalMessage()->getTextBody())->toContain('New grades: Databases', 'New grades: Algorithms')
        ->and($mail->getOriginalMessage()->getHtmlBody())->toContain('New grades: Databases')
        ->and(Delivery::query()->withStatus(DeliveryStatus::Sent)->count())->toBe(2)
        ->and(DB::table('email_digests')->sole()->status)->toBe('sent');
});

it('sends the last one at once when the person no longer wants summaries', function (): void {
    mark($this->person, 'one');
    NotificationSettings::query()->change($this->person->id, ['email_digest' => 'off']);

    resolve(QueueSummaries::class)->handle();

    expect($this->outbox->emails())->toBe(['Your summary: 1 new']);
});

it('leaves out what has been read, and sends nothing when that was all', function (): void {
    mark($this->person, 'one');
    Notification::query()->update(['read_at' => now()]);

    resolve(SendSummary::class)->handle($this->person->id);

    expect($this->outbox->emails())->toBe([])->and(Delivery::query()->sole()->reason)->toBe(Reason::AlreadyRead);
});

it('gives up when the address is gone', function (): void {
    mark($this->person, 'one');
    $this->person->update(['email_verified_at' => null]);

    resolve(SendSummary::class)->handle($this->person->id);
    resolve(SendSummary::class)->handle($this->person->id);

    expect(Delivery::query()->sole()->reason)->toBe(Reason::NotConfigured);
});

it('lists 50 and counts the rest', function (): void {
    foreach (range(1, 52) as $number) {
        mark($this->person, "n{$number}");
    }

    resolve(SendSummary::class)->handle($this->person->id);

    [$mail] = Mail::mailer()->getSymfonyTransport()->messages()->all();
    expect($mail->getOriginalMessage()->getTextBody())->toContain('And 2 more in Kani.')
        ->and(mb_substr_count((string) $mail->getOriginalMessage()->getTextBody(), '- New grades'))->toBe(50);
});

it('tries three times when the mail server is not reached', function (): void {
    Mail::shouldReceive('mailer->to->send')->andThrow(new TransportException('Connection could not be established'));
    app()->instance(Factory::class, Mail::getFacadeRoot());
    mark($this->person, 'one');

    $states = [];

    foreach (range(1, 3) as $ignored) {
        resolve(SendSummary::class)->handle($this->person->id);
        $states[] = Delivery::query()->sole()->status;
    }

    expect($states)->toBe([DeliveryStatus::Summary, DeliveryStatus::Summary, DeliveryStatus::Failed])
        ->and(DB::table('email_digests')->where('status', 'failed')->count())->toBe(3);
});

it('never repeats a summary that a stopped worker may have sent', function (): void {
    mark($this->person, 'one');
    Delivery::query()->update(['status' => DeliveryStatus::Sending]);
    DB::table('email_digests')->insert(['user_id' => $this->person->id, 'max_delivery_id' => 1, 'item_count' => 1, 'status' => 'sending']);
    DB::table('email_digests')->update(['created_at' => now()]);
    $this->travel(11)->minutes();

    resolve(ReleaseDeliveries::class)->handle();

    expect(DB::table('email_digests')->sole()->status)->toBe('failed')
        ->and(Delivery::query()->on(Channel::Email)->sole()->reason)->toBe(Reason::Unconfirmed);
});

it('makes one job for each person', function (): void {
    mark($this->person, 'one');
    mark($this->person, 'two');
    $this->travelTo('2026-12-25 14:05:00');
    Queue::fake();

    resolve(QueueSummaries::class)->handle();

    Queue::assertPushedTimes(RunSendSummary::class, 1);
});
