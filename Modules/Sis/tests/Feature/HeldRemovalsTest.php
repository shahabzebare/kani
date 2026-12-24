<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Modules\Courses\Data\SyncedCourse;
use Modules\Courses\Enums\MemberStatus;
use Modules\Courses\Models\CourseMember;
use Modules\Sis\Actions\ApproveHeldRemovals;
use Modules\Sis\Actions\CleanUpSync;
use Modules\Sis\Actions\DropHeldRemovals;
use Modules\Sis\Actions\RunHeldRemovals;
use Modules\Sis\Actions\RunSync;
use Modules\Sis\Actions\StartSync;
use Modules\Sis\Enums\HoldReason;
use Modules\Sis\Enums\SyncFailure;
use Modules\Sis\Enums\SyncStatus;
use Modules\Sis\Enums\SyncTrigger;
use Modules\Sis\Jobs\RunCleanUpSync;
use Modules\Sis\Jobs\RunHeldRemovalsJob;
use Modules\Sis\Jobs\RunSyncJob;
use Modules\Sis\Jobs\StartNightlySync;
use Modules\Sis\Models\PendingRemoval;
use Modules\Sis\Models\SisConnection;
use Modules\Sis\Models\SyncChangeRecord;
use Modules\Sis\Models\SyncProblemRecord;
use Modules\Sis\Models\SyncRun;
use Modules\Users\Data\SyncedPerson;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Events\AccountAnonymised;
use Modules\Users\Models\User;
use Tests\Support\FakeStudentSystem;
use Tests\Support\Sync;

function activeMembers(): int
{
    return CourseMember::query()->where('status', MemberStatus::Active)->count();
}

/**
 * Half of the enrolments are missing, as after a broken export.
 */
function halveEnrolments(FakeStudentSystem $sis): SyncRun
{
    $sis->enrolments = array_slice($sis->enrolments, 0, 10);

    return Sync::run();
}

beforeEach(function (): void {
    $this->sis = Sync::connect();
    $this->sis->addStudents(29);
    Sync::run();
    $this->admin = User::factory()->createOne();
});

it('holds the removals of a half-empty answer until somebody approves', function (): void {
    $run = halveEnrolments($this->sis);

    expect($run->status)->toBe(SyncStatus::HeldForApproval)
        ->and($run->hold_reason)->toBe(HoldReason::ManyMembers)
        ->and(activeMembers())->toBe(30)
        ->and(PendingRemoval::query()->ofRun($run->id)->count())->toBe(20);

    resolve(ApproveHeldRemovals::class)->handle($run->id, $this->admin->id);

    expect($run->refresh()->status)->toBe(SyncStatus::Succeeded)
        ->and($run->approved_by)->toBe($this->admin->id)
        ->and($run->counts)->toBe(['membership' => ['suspended' => 20]])
        ->and(activeMembers())->toBe(10)
        ->and(PendingRemoval::query()->count())->toBe(0);

    resolve(RunHeldRemovals::class)->handle($run->id);
    expect($run->refresh()->counts)->toBe(['membership' => ['suspended' => 20]]);
});

it('holds when many accounts would close', function (): void {
    foreach (range(1, 12) as $number) {
        $this->sis->people["S{$number}"] = new SyncedPerson("S{$number}", "Student {$number}", 'Ahmed', studentNumber: "2026-{$number}", status: AccountStatus::Suspended);
    }

    $run = Sync::run();

    expect($run->hold_reason)->toBe(HoldReason::ManyAccounts)
        ->and(User::query()->where('status', AccountStatus::Suspended)->count())->toBe(0);
});

it('holds when one course loses more than half of its people', function (): void {
    $this->sis->courses['CS102'] = new SyncedCourse('CS102', 'T1', 'CS', 'Networks');
    $this->sis->addStudents(10, 'CS102');
    $this->sis->addStudents(400, from: 100);
    Sync::run();

    foreach (range(1, 6) as $number) {
        $this->sis->leave("S{$number}", 'CS102');
    }

    expect(Sync::run()->hold_reason)->toBe(HoldReason::CourseEmptied);
});

it('forgets held removals when the next sync has a full answer', function (): void {
    $all = $this->sis->enrolments;
    $held = halveEnrolments($this->sis);
    $this->sis->enrolments = $all;
    $run = Sync::run();

    expect($held->refresh()->status)->toBe(SyncStatus::SucceededWithoutRemovals)
        ->and($run->status)->toBe(SyncStatus::Succeeded)
        ->and($run->counts)->toBe([])
        ->and(PendingRemoval::query()->count())->toBe(0);
});

it('lets everyone stay when the removals are refused or nobody answers', function (): void {
    $first = halveEnrolments($this->sis);
    $second = halveEnrolments($this->sis);
    resolve(DropHeldRemovals::class)->handle($second->id);

    expect($first->refresh()->status)->toBe(SyncStatus::SucceededWithoutRemovals)
        ->and($second->refresh()->status)->toBe(SyncStatus::SucceededWithoutRemovals)
        ->and(fn () => resolve(ApproveHeldRemovals::class)->handle($second->id, $this->admin->id))->toThrow(ValidationException::class);

    $third = halveEnrolments($this->sis);
    $this->travel(23)->hours();
    resolve(CleanUpSync::class)->handle();
    expect($third->refresh()->status)->toBe(SyncStatus::HeldForApproval);

    $this->travel(2)->hours();
    dispatch(new RunCleanUpSync);
    expect($third->refresh()->status)->toBe(SyncStatus::SucceededWithoutRemovals)
        ->and(activeMembers())->toBe(30);
});

it('does not approve while a sync is running', function (): void {
    $held = halveEnrolments($this->sis);
    Queue::fake();
    resolve(StartSync::class)->handle(SyncTrigger::Manual, $this->admin->id);

    expect(fn () => resolve(ApproveHeldRemovals::class)->handle($held->id, $this->admin->id))->toThrow(ValidationException::class, __('sis.already_running'));
});

it('puts long work on its own connection and marks it failed when the worker is lost', function (): void {
    $held = halveEnrolments($this->sis);
    Queue::fake();
    resolve(ApproveHeldRemovals::class)->handle($held->id, $this->admin->id);
    Queue::assertPushedOn('sis', RunHeldRemovalsJob::class, fn (RunHeldRemovalsJob $job): bool => $job->connection === 'long');
    new RunHeldRemovalsJob($held->id)->failed();
    expect($held->refresh()->error)->toBe(SyncFailure::Interrupted);

    resolve(StartSync::class)->handle(SyncTrigger::Manual, $this->admin->id);
    Queue::assertPushedOn('sis', RunSyncJob::class);
    $run = SyncRun::query()->newestFirst()->firstOrFail();
    new RunSyncJob($run->id)->failed();
    new RunSyncJob($run->id)->failed();

    expect($run->refresh()->error)->toBe(SyncFailure::Interrupted)
        ->and($run->triggered_by)->toBe($this->admin->id)
        ->and(SisConnection::query()->sole()->consecutive_failures)->toBe(2);

    // A second delivery of the same job does nothing.
    resolve(RunSync::class)->handle($run->id);
    expect($run->refresh()->status)->toBe(SyncStatus::Failed);
});

it('runs one sync at a time and recovers from one that was lost', function (): void {
    Queue::fake();
    $start = resolve(StartSync::class);
    $start->handle(SyncTrigger::Manual);

    expect(fn () => $start->handle(SyncTrigger::Manual))->toThrow(ValidationException::class, __('sis.already_running'));

    $this->travel(76)->minutes();
    $start->handle(SyncTrigger::Manual);

    expect(SyncRun::query()->where('error', SyncFailure::Interrupted)->count())->toBe(1);
});

it('starts at night, but not while it is paused', function (): void {
    SisConnection::query()->update(['paused' => true]);
    dispatch(new StartNightlySync);
    expect(SyncRun::query()->count())->toBe(1);

    SisConnection::query()->update(['paused' => false]);
    dispatch(new StartNightlySync);
    expect(SyncRun::query()->count())->toBe(2);

    $event = array_find(resolve(Schedule::class)->events(), fn (Event $event): bool => $event->description === StartNightlySync::class);
    expect($event?->expression)->toBe('0 2 * * *')
        ->and($event?->timezone)->toBe('Asia/Baghdad');
});

it('deletes old lines of the log', function (): void {
    DB::table('sis_sync_changes')->orderBy('id')->limit(1)->update(['created_at' => now()->subDays(396)]);
    $before = SyncChangeRecord::query()->count();
    resolve(CleanUpSync::class)->handle();

    expect(SyncChangeRecord::query()->count())->toBe($before - 1);
});

it('removes personal data from the log with the account', function (): void {
    $this->sis->people['S1'] = new SyncedPerson('S1', 'Lana', studentNumber: '2026-1', email: 'broken');
    Sync::run();
    $user = User::query()->where('sis_person_id', 'S1')->sole();
    $about = SyncChangeRecord::query()->where('entity', 'user')->where('subject_id', $user->id);
    expect($about->clone()->whereNotNull('after')->count())->toBe(1)
        ->and(SyncProblemRecord::query()->count())->toBe(1);

    event(new AccountAnonymised($user->id, $this->admin->id));

    expect($about->clone()->whereNotNull('after')->count())->toBe(0)
        ->and($about->count())->toBe(2)
        ->and(SyncProblemRecord::query()->count())->toBe(0);
});

it('tells on the home page what waits for a person, and only those who run the sync', function (): void {
    $attention = fn (User $user): array => array_column(json_decode((string) json_encode($this->actingAs($user)->get('/')->assertOk()->inertiaProps('attention')), true), 'url', 'key');
    $registrar = User::factory()->staff(StaffRole::Registrar)->createOne();

    expect($attention($registrar))->toBe([]);

    $run = halveEnrolments($this->sis);
    SyncProblemRecord::query()->toBase()->insert(['code' => 'course_missing', 'entity' => 'course', 'external_id' => 'X1', 'details' => '{}', 'details_hash' => 'x', 'last_seen_run_id' => $run->id]);
    SisConnection::query()->update(['consecutive_failures' => 2]);

    expect($attention($registrar))->toBe(['sis.failing' => '/admin/student-system', 'sis.held' => "/admin/student-system/runs/{$run->id}", 'sis.problems' => '/admin/student-system/problems'])
        ->and($attention($this->admin))->toBe([]);

    // Whoever paused the sync knows that it doesn't run.
    SisConnection::query()->update(['paused' => true]);
    expect($attention($registrar))->not->toHaveKey('sis.failing');

    SisConnection::query()->delete();
    expect($attention($registrar))->toBe([]);
});
