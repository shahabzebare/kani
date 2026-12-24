<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Modules\Assignments\Events\DueDateMovedEarlier;
use Modules\Assignments\Jobs\RunRecalculatePenalties;
use Modules\Assignments\Models\Assignment;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\ContentItem;
use Modules\Files\Models\File;
use Modules\Grades\Contracts\ActivityColumns;
use Tests\Support\Campus;
use Tests\Support\Coursework;

beforeEach(function (): void {
    $this->travelTo('2027-01-01 09:00:00');
    $this->course = Campus::course();
    $this->section = Campus::section($this->course);
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->student = Campus::member($this->course, CourseRole::Student);
    $this->actingAs($this->teacher)->from('/back');
    $this->form = ['title' => 'ER to tables', 'maxPoints' => 20, 'dueAt' => '2027-01-08T23:59'];
});

it('opens an empty form with what the course offers', function (): void {
    Coursework::lateRules([], [1440 => 5], 50);

    $this->get("/sections/{$this->section->id}/assignments/create")->assertOk()->assertInertia(fn ($page) => $page
        ->component('Assignments::Form')
        ->where('isNew', true)
        ->where('values.maxFiles', 3)
        ->where('values.gradeReleaseMode', 'manual')
        ->where('action', "/sections/{$this->section->id}/assignments")
        ->where('timeZone', 'Asia/Baghdad')
        ->has('categories', 1)
        ->where('lateRules.scope', 'university')
        ->where('lateRules.steps', [['upToMinutes' => 1440, 'percent' => 5], ['upToMinutes' => null, 'percent' => 50]]));

    $this->actingAs($this->student)->get("/sections/{$this->section->id}/assignments/create")->assertForbidden();
    $this->get('/sections/999999/assignments/create')->assertNotFound();
});

it("adds an assignment at the university's clock", function (): void {
    $file = Coursework::upload($this->teacher, 'schema.pdf');

    $this->post("/sections/{$this->section->id}/assignments", [
        ...$this->form,
        'instructions' => '<p>Map it.</p><script>alert(1)</script>',
        'fileIds' => [$file],
        'opensAt' => '2027-01-02T08:00',
        'cutoffAt' => '2027-01-10T23:59',
        'acceptsText' => true,
        'wordLimit' => 500,
        'allowedExtensions' => ['pdf', 'docx'],
        'passPoints' => 10,
    ])->assertSessionHasNoErrors()->assertRedirect();

    $assignment = Assignment::query()->sole();
    $column = resolve(ActivityColumns::class)->findMany([$assignment->id])[$assignment->id];

    expect($assignment->due_at->toIso8601ZuluString())->toBe('2027-01-08T20:59:00Z')
        ->and($assignment->instructions)->toBe('<p>Map it.</p>')
        ->and($assignment->allowed_extensions)->toBe(['pdf', 'docx'])
        ->and($assignment->max_file_bytes)->toBe(20 * 1024 * 1024)
        ->and($column->maxPoints)->toBe('20.000')
        ->and($column->passPoints)->toBe('10.000')
        ->and(File::query()->findOrFail($file)->expires_at)->toBeNull();

    $this->get("/assignments/{$assignment->id}/edit")->assertInertia(fn ($page) => $page
        ->where('values.dueAt', '2027-01-08T23:59')
        ->where('values.passPoints', 10)
        ->where('values.fileIds', [$file])
        ->where('files.0.name', 'schema.pdf')
        ->where('hasWork', false)
        ->where('lateRules', null)
        ->where('lateRulesUrl', "/late-rules/assignment/{$assignment->id}"));
});

it('changes an assignment and shows the new title and points everywhere', function (): void {
    $assignment = Coursework::assignment($this->course);

    $this->put("/assignments/{$assignment->id}", [...$this->form, 'title' => 'Normal forms', 'maxPoints' => null, 'isVisible' => false])
        ->assertRedirect("/assignments/{$assignment->id}");

    expect(ContentItem::query()->findOrFail($assignment->id)->only('title', 'is_visible'))->toBe(['title' => 'Normal forms', 'is_visible' => false])
        ->and(resolve(ActivityColumns::class)->findMany([$assignment->id]))->toBe([]);
    $this->get("/assignments/{$assignment->id}/edit")->assertInertia(fn ($page) => $page->where('values.maxPoints', null));
    $this->actingAs($this->student)->put("/assignments/{$assignment->id}", $this->form)->assertNotFound();
});

it('refuses dates and points that contradict each other', function (array $change, string $field): void {
    $this->post("/sections/{$this->section->id}/assignments", [...$this->form, ...$change])->assertSessionHasErrors($field);

    expect(Assignment::query()->count())->toBe(0);
})->with([
    'due before it opens' => [['opensAt' => '2027-01-09T08:00'], 'dueAt'],
    'cut-off before due' => [['cutoffAt' => '2027-01-08T23:58'], 'cutoffAt'],
    'cut-off before it opens' => [['dueAt' => null, 'opensAt' => '2027-01-09T08:00', 'cutoffAt' => '2027-01-08T08:00'], 'cutoffAt'],
    'pass mark above the maximum' => [['passPoints' => 21], 'passPoints'],
    'pass mark without points' => [['maxPoints' => null, 'passPoints' => 1], 'passPoints'],
    'penalties without a due date' => [['dueAt' => null, 'latePenalties' => true], 'latePenalties'],
    'a file type that is never safe' => [['allowedExtensions' => ['exe']], 'allowedExtensions.0'],
    'another date format' => [['dueAt' => '8 January'], 'dueAt'],
]);

it('protects students who have started', function (): void {
    $assignment = Coursework::assignment($this->course, ['due_at' => '2027-01-08 20:59:00']);
    Coursework::grade(Coursework::submission($assignment, $this->student), 15);

    $this->put("/assignments/{$assignment->id}", [...$this->form, 'requireSubmit' => false])->assertSessionHasErrors('requireSubmit');
    $this->put("/assignments/{$assignment->id}", [...$this->form, 'maxPoints' => 14.5])->assertSessionHasErrors(['maxPoints' => __('assignments.form.max_below_grades', ['points' => '15'])]);
    $this->put("/assignments/{$assignment->id}", [...$this->form, 'maxPoints' => null])->assertSessionHasErrors('maxPoints');
    $this->put("/assignments/{$assignment->id}", $this->form)->assertSessionHasNoErrors();
});

it('asks what a new due date does to grades that were given', function (): void {
    Bus::fake([RunRecalculatePenalties::class]);
    $assignment = Coursework::assignment($this->course, ['due_at' => '2027-01-08 20:59:00', 'late_penalty_enabled' => true]);
    Coursework::grade(Coursework::submission($assignment, $this->student), 15);
    $form = [...$this->form, 'latePenalties' => true, 'dueAt' => '2027-01-07T23:59'];
    $path = "/assignments/{$assignment->id}";

    $this->put($path, $form)->assertSessionHasErrors('recalculate');
    $this->put($path, [...$form, 'recalculate' => false])->assertSessionHasNoErrors();
    Bus::assertNothingDispatched();

    $this->put($path, [...$form, 'dueAt' => '2027-01-06T23:59', 'recalculate' => true])->assertSessionHasNoErrors();
    Bus::assertDispatchedTimes(RunRecalculatePenalties::class, 1);
});

it('works penalties out again when the points change, because they are a part of them', function (): void {
    Bus::fake([RunRecalculatePenalties::class]);
    $assignment = Coursework::assignment($this->course, ['due_at' => '2027-01-08 20:59:00', 'late_penalty_enabled' => true]);

    $this->put("/assignments/{$assignment->id}", [...$this->form, 'latePenalties' => true, 'maxPoints' => 40])->assertSessionHasNoErrors();

    Bus::assertDispatched(fn (RunRecalculatePenalties $job): bool => $job->assignmentId === $assignment->id);
});

it('lists the assignments of a course with what waits', function (): void {
    $later = Coursework::assignment($this->course, ['due_at' => null], item: ['title' => 'Essay']);
    $first = Coursework::assignment($this->course, item: ['is_visible' => false]);
    Coursework::assignment($this->course, item: ['deleted_at' => now(), 'position' => null]);
    Coursework::submission($first, $this->student);
    $path = "/courses/{$this->course->id}/assignments";
    $this->get($path);

    $this->expectsDatabaseQueryCount(4);
    $this->get($path)->assertOk()->assertInertia(fn ($page) => $page
        ->component('Assignments::Index')
        ->has('assignments', 2)
        ->where('assignments.0.id', $first->id)
        ->where('assignments.0.isVisible', false)
        ->where('assignments.0.submitted', 1)
        ->where('assignments.0.needsGrading', 1)
        ->where('assignments.0.url', "/assignments/{$first->id}/submissions")
        ->where('assignments.1.id', $later->id)
        ->where('assignments.1.submitted', 0)
        ->where('pages.total', 2)
        // Other modules add tabs too, so the position isn't fixed.
        ->where('course.tabs', fn (Collection $tabs): bool => $tabs->where('key', 'assignments')->pluck('url')->all() === [$path])
        ->where('lateRulesUrl', "/late-rules/course/{$this->course->id}"));
});

it('keeps the list from students', function (): void {
    $this->actingAs($this->student)->get("/courses/{$this->course->id}/assignments")->assertForbidden();
    $this->get('/courses/999999/assignments')->assertNotFound();
});

it('announces an earlier due date to students who still have work to do', function (?string $before, ?string $after, bool $announces): void {
    $this->post("/sections/{$this->section->id}/assignments", [...$this->form, 'dueAt' => $before])->assertSessionHasNoErrors();
    $id = Assignment::query()->sole()->id;
    Event::fake([DueDateMovedEarlier::class]);

    $this->put("/assignments/{$id}", [...$this->form, 'dueAt' => $after])->assertSessionHasNoErrors();

    if ($announces) {
        Event::assertDispatched(fn (DueDateMovedEarlier $event): bool => $event->assignmentId === $id
            && $event->actorId === $this->teacher->id
            && $event->studentIds === [$this->student->id]);
    } else {
        Event::assertNotDispatched(DueDateMovedEarlier::class);
    }
})->with([
    'earlier' => ['2027-01-08T23:59', '2027-01-07T23:59', true],
    'a first one' => [null, '2027-01-07T23:59', true],
    'later' => ['2027-01-08T23:59', '2027-01-09T23:59', false],
    'the same' => ['2027-01-08T23:59', '2027-01-08T23:59', false],
    'already over' => ['2027-01-08T23:59', '2026-12-30T23:59', false],
    'none any more' => ['2027-01-08T23:59', null, false],
]);

it('announces nothing when nobody has work to do', function (): void {
    $empty = Campus::course();
    $this->actingAs(Campus::member($empty, CourseRole::Teacher));
    $this->post('/sections/'.Campus::section($empty)->id.'/assignments', $this->form)->assertSessionHasNoErrors();
    Event::fake([DueDateMovedEarlier::class]);

    $this->put('/assignments/'.Assignment::query()->sole()->id, [...$this->form, 'dueAt' => '2027-01-07T23:59'])->assertSessionHasNoErrors();

    Event::assertNotDispatched(DueDateMovedEarlier::class);
});
