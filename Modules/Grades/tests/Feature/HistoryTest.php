<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\Event as ScheduledEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Modules\Courses\Enums\CourseRole;
use Modules\Grades\Jobs\RecomputeGradebook;
use Modules\Grades\Jobs\RunDueChanges;
use Modules\Grades\Jobs\RunSealHistory;
use Modules\Grades\Models\GradeEntry;
use Modules\Grades\Models\GradeEvent;
use Modules\Grades\Services\GradeRecords;
use Modules\Users\Contracts\KeepsAccounts;
use Modules\Users\Models\User;
use RuntimeException;
use Tests\Support\Campus;
use Tests\Support\Marks;

beforeEach(function (): void {
    Bus::fake([RecomputeGradebook::class]);
    $this->course = Campus::course();
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->actingAs($this->teacher);
    $this->root = Marks::root($this->course);
    $this->lab = Marks::column($this->root, 'Lab', 10);
    $this->student = Marks::student($this->course, []);
    $this->url = "/courses/{$this->course->id}/grades";
});

it('tells the story of a mark', function (): void {
    foreach (['6', '7', ''] as $version => $points) {
        $this->putJson("{$this->url}/columns/{$this->lab->id}/marks", ['marks' => [['userId' => $this->student, 'points' => $points, 'version' => $version]]]);
    }

    $lines = $this->get("{$this->url}/history?student={$this->student}&column={$this->lab->id}")->inertiaProps('lines');

    expect(array_column($lines, 'changes'))->toBe([
        [['field' => 'points', 'old' => '7', 'new' => null]],
        [['field' => 'points', 'old' => '6', 'new' => '7']],
        [['field' => 'points', 'old' => null, 'new' => '6']],
    ])
        ->and($lines[0]['part'])->toBe('Lab')
        ->and($lines[0]['source'])->toBe('gradebook')
        ->and($lines[0]['actor'])->toBeString()->not->toBe($lines[0]['student']);

    $this->get("{$this->url}/history?revised=1")->assertInertia(fn ($page) => $page->has('lines', 2)->where('filter.revised', true)->where('student', null));
});

it('names what changed in the gradebook itself', function (): void {
    $work = Marks::category($this->root, 'Coursework');
    $this->put("{$this->url}/columns/{$this->lab->id}", ['categoryId' => $work->id, 'name' => 'Lab work', 'maxPoints' => '10', 'isExtraCredit' => true]);
    $this->put("{$this->url}/categories/{$work->id}", ['name' => 'Practical', 'aggregation' => 'weighted']);
    $this->put("{$this->url}/settings", ['maxPoints' => '50', 'passPercent' => '50', 'displayDecimals' => 2, 'allowOverMax' => false]);

    $lines = $this->get("{$this->url}/history")->inertiaProps('lines');

    expect(array_column($lines, 'part'))->toBe([null, 'Practical', 'Lab work'])
        ->and($lines[0]['changes'])->toBe([['field' => 'max_points', 'old' => '100', 'new' => '50']])
        ->and($lines[1]['changes'])->toEqualCanonicalizing([['field' => 'name', 'old' => 'Coursework', 'new' => 'Practical'], ['field' => 'aggregation', 'old' => 'points', 'new' => 'weighted']])
        ->and(collect($lines[2]['changes'])->keyBy('field')->map(fn (array $change): array => [$change['old'], $change['new']])->sortKeys()->all())->toBe([
            'category_id' => ['Course total', 'Practical'], 'is_extra_credit' => [false, true], 'name' => ['Lab', 'Lab work'],
        ]);
});

it('goes through a long history page by page', function (): void {
    GradeEvent::factory()->count(60)->create(['course_id' => $this->course->id, 'grade_item_id' => $this->lab->id, 'user_id' => $this->student]);

    $first = $this->get("{$this->url}/history");
    expect($first->inertiaProps('lines'))->toHaveCount(50)->and($first->inertiaProps('isFirst'))->toBeTrue();

    $second = $this->get("{$this->url}/history?from={$first->inertiaProps('older')}");
    expect($second->inertiaProps('lines'))->toHaveCount(10)->and($second->inertiaProps('older'))->toBeNull()->and($second->inertiaProps('isFirst'))->toBeFalse()
        ->and(array_intersect(array_column($first->inertiaProps('lines'), 'id'), array_column($second->inertiaProps('lines'), 'id')))->toBe([]);
});

it('is empty at first and closed to students', function (): void {
    $this->get("{$this->url}/history?student={$this->student}")->assertInertia(fn ($page) => $page->component('Grades::History')
        ->where('lines', [])->where('columns', [['id' => $this->lab->id, 'title' => 'Lab']])->whereType('student', 'string'));

    $this->actingAs(User::query()->findOrFail($this->student))->get("{$this->url}/history")->assertForbidden();
});

it('seals every finished day and finds a line that somebody changed', function (): void {
    dispatch_sync(new RunSealHistory);
    expect(DB::table('grade_event_seals')->count())->toBe(0);
    $this->artisan('grades:verify-history')->assertSuccessful();

    GradeEvent::factory()->createOne(['course_id' => $this->course->id, 'occurred_at' => now()->subDays(4)]);
    GradeEvent::factory()->createOne(['course_id' => $this->course->id, 'occurred_at' => now()->subDays(2)]);
    dispatch_sync(new RunSealHistory);
    $sealed = DB::table('grade_event_seals')->count();
    dispatch_sync(new RunSealHistory);

    // The quiet days in between are sealed too.
    expect($sealed)->toBeGreaterThanOrEqual(3)->and(DB::table('grade_event_seals')->count())->toBe($sealed);
    $this->artisan('grades:verify-history')->assertSuccessful();

    DB::unprepared("ALTER TABLE grade_events DISABLE TRIGGER grade_events_append_only; UPDATE grade_events SET reason = 'Nothing to see here'; ALTER TABLE grade_events ENABLE TRIGGER grade_events_append_only;");
    Exceptions::fake();
    $this->artisan('grades:verify-history')->assertFailed()->expectsOutputToContain(now()->subDays(4)->utc()->toDateString());
    Exceptions::assertReported(RuntimeException::class);
});

it('plans its own work', function (): void {
    $planned = array_map(fn (ScheduledEvent $event): string => $event->expression.' '.($event->description ?? $event->command ?? ''), resolve(Schedule::class)->events());

    expect(implode("\n", $planned))->toContain('* * * * * '.RunDueChanges::class)->toContain('30 1 * * * '.RunSealHistory::class)->toContain('grades:verify-history');
});

it('keeps the account of a person with marks', function (): void {
    $keepers = collect(app()->tagged(KeepsAccounts::class));
    expect($keepers->contains(fn (KeepsAccounts $keeper): bool => $keeper instanceof GradeRecords && $keeper->hasRecordsOf($this->student)))->toBeFalse();

    GradeEntry::factory()->createOne(['grade_item_id' => $this->lab->id, 'user_id' => $this->student, 'manual_points' => 5]);
    expect($keepers->contains(fn (KeepsAccounts $keeper): bool => $keeper instanceof GradeRecords && $keeper->hasRecordsOf($this->student)))->toBeTrue();
});
