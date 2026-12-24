<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Modules\Assignments\Events\GradesReleased;
use Modules\Assignments\Jobs\RunRecalculatePenalties;
use Modules\Assignments\Models\AssignmentGrade;
use Modules\Assignments\Models\LatePenaltyPolicy;
use Modules\Assignments\Services\AssignmentsNavigation;
use Modules\Assignments\Services\LateRules;
use Modules\Courses\Enums\CourseRole;
use Modules\Grades\Models\GradeEntry;
use Modules\Grades\Models\GradeItem;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Models\User;
use Tests\Support\Campus;
use Tests\Support\Coursework;

beforeEach(function (): void {
    Event::fake([GradesReleased::class]);
    $this->university = Campus::university();
    $this->college = OrgUnit::factory()->under($this->university)->createOne();
    $this->department = OrgUnit::factory()->under($this->college)->createOne();
    $this->course = Campus::course(['org_unit_id' => $this->department->id]);
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->student = Campus::member($this->course, CourseRole::Student);
    $this->registrar = User::factory()->staff(StaffRole::Registrar)->createOne();
    $this->rules = ['steps' => [['upToMinutes' => 1440, 'percent' => 10]], 'finalPercent' => 60];
    $this->actingAs($this->registrar)->from('/back');
});

it('uses the nearest rules', function (): void {
    $assignment = Coursework::assignment($this->course, ['late_penalty_enabled' => true]);
    $percent = fn (): ?float => resolve(LateRules::class)->of($assignment)?->steps->last()?->penalty_percent;

    expect($percent())->toBeNull();

    foreach ([
        [[], 10.0],
        [['org_unit_id' => $this->college->id], 20.0],
        [['org_unit_id' => $this->department->id], 30.0],
        [['course_id' => $this->course->id], 40.0],
        [['assignment_id' => $assignment->id], 50.0],
    ] as [$place, $final]) {
        Coursework::lateRules($place, [], $final);
        expect($percent())->toBe($final);
    }

    $assignment->update(['late_penalty_enabled' => false]);
    expect($percent())->toBeNull();
});

it('shows the course office every place, and who has rules', function (): void {
    Coursework::lateRules(['org_unit_id' => $this->college->id], [], 20);

    $this->get('/admin/late-rules')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Assignments::LateRulesIndex')
        ->has('places', 3)
        ->where('places.0', ['unit' => null, 'depth' => 0, 'hasRules' => false, 'url' => '/late-rules/university/0'])
        ->where('places.1.hasRules', true)
        ->where('places.2.url', "/late-rules/unit/{$this->department->id}"));

    $manager = User::factory()->staff(StaffRole::OrgManager, $this->college)->createOne();
    $this->actingAs($manager)->get('/admin/late-rules')->assertInertia(fn ($page) => $page->has('places', 2)->where('places.0.depth', 1));
    $this->get("/late-rules/unit/{$this->department->id}")->assertOk();
    $this->get('/late-rules/university/0')->assertForbidden();
    $this->actingAs($this->teacher)->get('/admin/late-rules')->assertForbidden();
});

it('offers late rules in the menu of the course office only', function (): void {
    $keys = fn (): string => json_encode($this->get('/courses')->inertiaProps('navigation'), JSON_THROW_ON_ERROR);

    expect($keys())->toContain('assignments.late');
    $this->actingAs($this->teacher);
    expect($keys())->not->toContain('assignments.late');
    auth()->logout();
    expect(resolve(AssignmentsNavigation::class)->navigation(request())->sections)->toBe([]);
});

it('shows a place its own rules and those it would fall back to', function (): void {
    Coursework::lateRules([], [], 10);
    Coursework::lateRules(['org_unit_id' => $this->college->id], [60 => 5], 20);
    $assignment = Coursework::assignment($this->course);

    $this->get("/late-rules/unit/{$this->college->id}")->assertInertia(fn ($page) => $page
        ->component('Assignments::LateRules')
        ->where('course', null)
        ->where('own.steps.0', ['upToMinutes' => 60, 'percent' => 5])
        ->where('inherited.scope', 'university')
        ->where('backUrl', '/admin/late-rules'));
    $this->get('/late-rules/university/0')->assertInertia(fn ($page) => $page->where('own.scope', 'university')->where('inherited', null));

    $this->actingAs($this->teacher)->get("/late-rules/course/{$this->course->id}")->assertInertia(fn ($page) => $page
        ->where('own', null)
        ->where('inherited.scope', 'unit')
        ->where('course.id', $this->course->id)
        ->where('backUrl', "/courses/{$this->course->id}/assignments"));
    $this->get("/late-rules/assignment/{$assignment->id}")->assertInertia(fn ($page) => $page->where('name', 'ER to tables')->where('backUrl', "/assignments/{$assignment->id}/edit"));

    $this->actingAs($this->student)->get("/late-rules/course/{$this->course->id}")->assertForbidden();
    $this->get("/late-rules/assignment/{$assignment->id}")->assertForbidden();
    $this->get('/late-rules/course/999999')->assertNotFound();
    $this->get('/late-rules/unit/999999')->assertNotFound();
    $this->get('/late-rules/planet/1')->assertNotFound();
});

it('works grades out again when rules change, down to the last student', function (): void {
    $assignment = Coursework::assignment($this->course, ['due_at' => now()->subHours(26), 'late_penalty_enabled' => true]);
    $other = Coursework::assignment($this->course, ['due_at' => now()->subHours(26)]);
    $released = Coursework::grade(Coursework::submission($assignment, $this->student), 15, ['released_at' => now()]);
    $zero = Coursework::grade(Coursework::submission($assignment, Campus::member($this->course, CourseRole::Student)), 0);
    Coursework::grade(Coursework::submission($other, $this->student), 15);

    foreach ([
        ['university/0', $this->registrar, 60, 3.0],
        ["unit/{$this->college->id}", $this->registrar, 50, 5.0],
        ["course/{$this->course->id}", $this->teacher, 40, 7.0],
        ["assignment/{$assignment->id}", $this->teacher, 30, 9.0],
    ] as [$place, $person, $final, $points]) {
        $this->actingAs($person)->put("/late-rules/{$place}", [...$this->rules, 'finalPercent' => $final])->assertSessionHasNoErrors()->assertRedirect('/back');
        expect($released->refresh()->final_points)->toBe($points)->and($released->points)->toBe(15.0);
    }

    // Rules that change nothing also write nothing.
    $this->put("/late-rules/assignment/{$assignment->id}", [...$this->rules, 'finalPercent' => 30]);

    expect($released->refresh()->version)->toBe(5)
        ->and($zero->refresh()->version)->toBe(1)
        ->and(GradeEntry::query()->where('user_id', $this->student->id)->sole()->activity_points)->toBe('9.000')
        ->and(AssignmentGrade::query()->where('assignment_id', $other->id)->sole()->final_points)->toBe(15.0);
    Event::assertDispatched(fn (GradesReleased $event): bool => $event->isChange && $event->studentIds === [$this->student->id]);

    $this->delete("/late-rules/assignment/{$assignment->id}")->assertRedirect('/back');
    expect($released->refresh()->final_points)->toBe(7.0)->and(LatePenaltyPolicy::query()->count())->toBe(3);
});

it('leaves finished courses and locked columns alone', function (Closure $finish): void {
    $assignment = Coursework::assignment($this->course, ['due_at' => now()->subHours(26), 'late_penalty_enabled' => true]);
    $grade = Coursework::grade(Coursework::submission($assignment, $this->student), 15);
    $finish($this->course);

    $this->put('/late-rules/university/0', $this->rules)->assertSessionHasNoErrors();

    expect($grade->refresh()->final_points)->toBe(15.0);
})->with([
    'archived' => [fn ($course) => $course->update(['archived_at' => now()])],
    'ended' => [fn ($course) => $course->update(['starts_at' => now()->subYear(), 'ends_at' => now()->subDay()])],
    'locked' => [fn () => GradeItem::query()->update(['locked_at' => now()])],
]);

it('ignores an assignment that is gone', function (): void {
    dispatch_sync(new RunRecalculatePenalties(999999));

    expect(AssignmentGrade::query()->count())->toBe(0);
});

it('wants later work to lose more', function (array $rules, string $field): void {
    $this->put('/late-rules/university/0', $rules)->assertSessionHasErrors($field);
})->with([
    'shorter' => [['steps' => [['upToMinutes' => 60, 'percent' => 5], ['upToMinutes' => 60, 'percent' => 10]], 'finalPercent' => 50], 'steps.1.upToMinutes'],
    'lower' => [['steps' => [['upToMinutes' => 60, 'percent' => 5], ['upToMinutes' => 120, 'percent' => 5]], 'finalPercent' => 50], 'steps.1.percent'],
    'lower at the end' => [['steps' => [['upToMinutes' => 60, 'percent' => 5]], 'finalPercent' => 4], 'finalPercent'],
    'more than everything' => [['steps' => [], 'finalPercent' => 101], 'finalPercent'],
]);
