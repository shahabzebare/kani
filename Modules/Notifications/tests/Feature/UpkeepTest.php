<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\Event as ScheduledEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Cache\Store;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Database\Events\NoPendingMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Notifications\Jobs\RunCheckWhatsApp;
use Modules\Notifications\Jobs\RunPruneNotifications;
use Modules\Notifications\Jobs\RunQueueSummaries;
use Modules\Notifications\Jobs\RunReleaseDeliveries;
use Modules\Notifications\Models\Delivery;
use Modules\Notifications\Models\Notification;
use Modules\Notifications\Services\Catalogue;
use Modules\Notifications\Services\WhatsAppPace;
use Modules\Users\Models\User;

it('knows every type after a migration, and keeps the rules that somebody changed', function (): void {
    expect(DB::table('notification_types')->count())->toBe(count(resolve(Catalogue::class)->all()));

    $admin = User::factory()->createOne();
    DB::table('notification_type_channels')->where('type_key', 'enrolment.added')->where('channel', 'email')->update(['state' => 'forced', 'updated_by' => $admin->id]);
    DB::table('notification_type_channels')->where('type_key', 'enrolment.added')->where('channel', 'push')->update(['state' => 'disallowed']);
    DB::table('notification_types')->insert(['key' => 'old.type', 'category' => 'grades', 'priority' => 'normal']);

    event(new NoPendingMigrations('up'));

    expect(DB::table('notification_type_channels')->where('type_key', 'enrolment.added')->pluck('state', 'channel')->all())->toEqual(['email' => 'forced', 'push' => 'permitted_on'])
        ->and(DB::table('notification_types')->where('key', 'old.type')->value('retired_at'))->not->toBeNull();
});

it('leaves the types alone when migrations are undone', function (): void {
    DB::table('notification_types')->delete();
    event(new MigrationsEnded('down'));

    Schema::partialMock()->shouldReceive('hasTable')->andReturnFalse();
    event(new MigrationsEnded('up'));

    expect(DB::table('notification_types')->count())->toBe(0);
});

it('has a text for every type, in every language', function (): void {
    foreach (resolve(Catalogue::class)->all() as $type) {
        foreach (['ckb', 'kmr-Arab', 'kmr', 'ar', 'en'] as $locale) {
            foreach (['name', 'title', 'text'] as $part) {
                expect(trans()->hasForLocale("{$type->texts}.{$part}", $locale))->toBeTrue("{$type->texts}.{$part} in {$locale}");
            }
        }
    }
});

it('runs its work on a schedule', function (): void {
    $times = collect(resolve(Schedule::class)->events())->mapWithKeys(fn (ScheduledEvent $event): array => [$event->description => $event->expression]);

    expect($times)->toMatchArray([
        RunReleaseDeliveries::class => '* * * * *',
        RunCheckWhatsApp::class => '* * * * *',
        RunQueueSummaries::class => '5 * * * *',
        RunPruneNotifications::class => '30 2 * * *',
    ]);

    foreach ([RunReleaseDeliveries::class, RunCheckWhatsApp::class, RunQueueSummaries::class] as $job) {
        dispatch(new $job);
    }
});

it('forgets old notifications, read ones sooner, and the log first', function (): void {
    $user = User::factory()->createOne();
    $add = function (int $days, bool $isRead) use ($user): int {
        $id = DB::table('notifications')->insertGetId([
            'user_id' => $user->id, 'type_key' => 'enrolment.added', 'priority' => 'normal', 'dedupe_key' => "{$days}", 'link_route' => 'settings', 'link_params' => '{}', 'params' => '{}',
            'created_at' => now()->subDays($days), 'read_at' => $isRead ? now()->subDays($days) : null,
        ]);
        DB::table('notification_deliveries')->insert(['notification_id' => $id, 'channel' => 'email', 'status' => 'sent', 'created_at' => now()->subDays($days)]);

        return $id;
    };

    $new = $add(10, true);
    $unread = $add(200, false);
    $add(201, true);
    $add(370, false);

    dispatch(new RunPruneNotifications);

    expect(Notification::query()->orderBy('id')->pluck('id')->all())->toBe([$new, $unread])
        ->and(Delivery::query()->sole()->notification_id)->toBe($new);
});

it('makes keys for push', function (): void {
    $this->artisan('kani:push-keys')->expectsOutputToContain('VAPID_PUBLIC_KEY=')->expectsOutputToContain('VAPID_PRIVATE_KEY=')->assertSuccessful();
});

it('needs a cache with locks to pace WhatsApp', function (): void {
    config(['notifications.whatsapp.seconds_between' => 1]);
    $cache = Mockery::mock(Repository::class);
    $cache->shouldReceive('getStore')->andReturn(Mockery::mock(Store::class));

    new WhatsAppPace($cache)->waitForTurn();
})->throws(UnexpectedValueException::class);
