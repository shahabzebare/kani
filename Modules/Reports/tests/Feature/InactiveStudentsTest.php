<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Modules\Assignments\Enums\SubmissionStatus;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\CourseMember;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Models\User;
use Tests\Support\Agenda;
use Tests\Support\Campus;
use Tests\Support\Coursework;
use Tests\Support\Sheet;
use Tests\Support\Talk;

/**
 * @return list<int> the students that the page lists
 */
function inactive(string $query = ''): array
{
    return array_column(array_column(test()->actingAs(test()->teacher)->get(test()->url.$query)->assertOk()->inertiaProps('rows'), 'person'), 'id');
}

beforeEach(function (): void {
    $this->travelTo('2026-12-20 09:00:00');
    $this->long = ['created_at' => now()->subMonths(4)];
    $this->course = Campus::course(['code' => 'CS 301', 'title' => 'Databases', 'starts_at' => now()->subMonths(3)]);
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->student = fn (?DateTimeInterface $opened = null): User => Campus::member($this->course, CourseRole::Student, [...$this->long, 'last_accessed_at' => $opened]);
    $this->url = "/courses/{$this->course->id}/reports/inactive";
});

it('lists who was away, those who never came first', function (): void {
    $away = ($this->student)(now()->subDays(20));
    $longer = ($this->student)(now()->subDays(40));
    $never = ($this->student)();
    ($this->student)(now()->subDays(3));

    expect(inactive())->toBe([$never->id, $longer->id, $away->id])
        ->and(inactive('?days=30'))->toBe([$never->id, $longer->id])
        ->and(inactive('?days=60'))->toBe([$never->id]);
    $this->get("{$this->url}?days=5")->assertSessionHasErrors('days');
    $this->get($this->url)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Reports::CourseInactive')
        ->where('days', 14)->where('students', 4)->where('isOver', false)
        ->where('rows.0.lastActiveAt', null)
        ->where('rows.1.lastActiveAt', now()->subDays(40)->toIso8601String()));
});

it('counts work, quizzes and discussions as activity', function (): void {
    $old = now()->subDays(50);
    $assignment = Coursework::assignment($this->course);
    $quiz = Agenda::quiz($this->course);
    $thread = Talk::thread(Talk::board($this->course), $this->teacher);
    $worked = ($this->student)($old);
    $drafted = ($this->student)($old);
    $tested = ($this->student)($old);
    $wrote = ($this->student)($old);
    $away = ($this->student)($old);
    Coursework::submission($assignment, $worked, ['first_saved_at' => $old, 'submitted_at' => now()->subDays(2)]);
    Coursework::submission($assignment, $drafted, ['status' => SubmissionStatus::Draft, 'first_saved_at' => $old, 'submitted_at' => null, 'updated_at' => now()->subDay()]);
    Agenda::attempt($quiz, $tested, 'graded', ['started_at' => now()->subDays(4)]);
    Talk::reply($thread, $wrote);
    // Long ago, and a grade that the teacher gave yesterday is no activity of the student.
    Coursework::grade(Coursework::submission($assignment, $away, ['first_saved_at' => now()->subDays(45), 'submitted_at' => now()->subDays(45), 'updated_at' => now()->subDay()]), 10);

    expect(inactive())->toBe([$away->id]);
    $this->get($this->url)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('rows.0.lastActiveAt', now()->subDays(45)->toIso8601String()));
});

it('gives newcomers and new courses time', function (): void {
    Campus::member($this->course, CourseRole::Student, ['created_at' => now()->subDays(5)]);
    Campus::member($this->course, CourseRole::Student, [...$this->long, 'starts_at' => now()->subDays(5)]);
    expect(inactive())->toBe([]);

    $student = ($this->student)();
    $this->course->update(['starts_at' => now()->subDays(10)]);
    expect(inactive())->toBe([])->and(inactive('?days=7'))->toBe([$student->id]);
});

it('leaves out accounts that are closed', function (): void {
    ($this->student)()->update(['status' => AccountStatus::Suspended]);
    expect(inactive())->toBe([]);
});

it('counts whole days at the university', function (): void {
    // Midnight in Duhok, 14 days ago, is 21:00 of the day before in UTC.
    $before = ($this->student)(new DateTimeImmutable('2026-12-05 20:59:00'));
    ($this->student)(new DateTimeImmutable('2026-12-05 21:00:00'));
    expect(inactive())->toBe([$before->id]);
});

it('says so when the course is over', function (array $change): void {
    ($this->student)();
    $this->course->update($change);
    $this->actingAs($this->teacher)->get($this->url)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('isOver', true));
})->with([[['ends_at' => '2026-12-19']], [['archived_at' => '2026-12-19']]]);

it('pages with a fixed number of queries', function (): void {
    CourseMember::factory()->count(52)->create(['user_id' => User::factory(), 'course_id' => $this->course->id, 'role' => CourseRole::Student, ...$this->long]);
    $this->actingAs($this->teacher);
    $this->expectsDatabaseQueryCount(9);
    $this->get("{$this->url}?page=2")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->has('rows', 2)->where('pages.total', 52));
});

it('is only for those who see the last visit of participants', function (): void {
    $viewer = Campus::member($this->course, CourseRole::Viewer);
    $this->actingAs($viewer)->get($this->url)->assertForbidden();
    $this->get("/courses/{$this->course->id}/reports/missing")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->has('reports', 2)->where('reports.1.kind', 'grades'));
});

it('exports the list', function (): void {
    $away = ($this->student)(now()->subDays(20));
    $never = ($this->student)();
    DB::table('users')->where('id', $never->id)->update(['student_number' => '77']);

    $sheets = Sheet::read($this->actingAs($this->teacher)->get("{$this->url}/export")->assertOk()->assertDownload('inactive-14d-CS-301-2026-12-20.xlsx'));
    expect($sheets['Inactive students'][1])->toBe(['77', resolve(UserDirectory::class)->findMany([$never->id])[$never->id]->name, 'Never'])
        ->and($sheets['Inactive students'][2][1])->toBe(resolve(UserDirectory::class)->findMany([$away->id])[$away->id]->name)
        ->and($sheets['Inactive students'][2][2]->format('Y-m-d'))->toBe('2026-11-30')
        ->and($sheets['About'][2][0])->toContain('14 days');
});
