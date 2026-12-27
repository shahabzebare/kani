<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\AcademicTerm;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\CourseMember;
use Modules\Grades\Contracts\ClassMarks;
use Modules\Grades\Enums\RoundingMode;
use Modules\Grades\Enums\TotalKind;
use Modules\Reports\ReadModels\CourseSets;
use Modules\Reports\ReadModels\CourseSpreads;
use Modules\Reports\Services\OneAtATime;
use Modules\Reports\Services\ReportsBusy;
use Modules\Reports\Services\Spread;
use Modules\Users\Enums\OrgUnitType;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Models\User;
use Tests\Support\Campus;
use Tests\Support\Coursework;
use Tests\Support\Marks;
use Tests\Support\Sheet;

/**
 * @return list<string> the codes of the listed courses
 */
function listed(User $user, string $path): array
{
    return array_column(test()->actingAs($user)->get($path)->assertOk()->inertiaProps('rows'), 'code');
}

beforeEach(function (): void {
    $this->travelTo('2026-12-20 09:00:00');
    Cache::flush();
    $this->term = AcademicTerm::factory()->createOne(['name' => ['en' => 'Autumn'], 'starts_on' => '2026-10-01', 'ends_on' => '2027-01-31']);
    $this->university = Campus::university();
    $this->science = OrgUnit::factory()->under($this->university, OrgUnitType::College)->createOne(['name' => ['en' => 'Science']]);
    $this->physics = OrgUnit::factory()->under($this->science, OrgUnitType::Department)->createOne(['name' => ['en' => 'Physics']]);
    $this->law = OrgUnit::factory()->under($this->university, OrgUnitType::College)->createOne(['name' => ['en' => 'Law']]);
    $this->course = fn (string $code, OrgUnit $unit, array $changes = []): Course => Campus::course(['code' => $code, 'title' => $code, 'org_unit_id' => $unit->id, 'term_id' => $this->term->id, 'starts_at' => '2026-10-01', ...$changes]);
    $this->away = fn (Course $course, ?User $user = null): CourseMember => CourseMember::factory()->createOne(['course_id' => $course->id, 'role' => CourseRole::Student, 'created_at' => '2026-10-01', 'user_id' => $user ?? User::factory()]);
    $this->admin = User::factory()->staff(StaffRole::SiteAdmin)->createOne();
    $this->dean = User::factory()->staff(StaffRole::OrgManager, $this->science)->createOne();
});

it('covers the units of a person and nothing else', function (): void {
    foreach (['PHY 1' => $this->physics, 'SCI 1' => $this->science, 'LAW 1' => $this->law] as $code => $unit) {
        $course = ($this->course)($code, $unit);
        ($this->away)($course);
        Coursework::assignment($course, ['due_at' => now()->subDay()]);
    }

    expect(listed($this->dean, '/admin/reports/missing'))->toBe(['PHY 1', 'SCI 1'])
        ->and(listed($this->dean, "/admin/reports/missing?unit={$this->physics->id}"))->toBe(['PHY 1'])
        ->and(listed($this->admin, '/admin/reports/missing'))->toBe(['LAW 1', 'PHY 1', 'SCI 1'])
        ->and(listed($this->admin, "/admin/reports/missing?unit={$this->science->id}"))->toBe(['PHY 1', 'SCI 1']);

    foreach (['missing', 'grades', 'inactive'] as $kind) {
        foreach ([$this->law->id, $this->university->id, 9999] as $unit) {
            $this->actingAs($this->dean)->get("/admin/reports/{$kind}?unit={$unit}")->assertNotFound();
            $this->get("/admin/reports/{$kind}/export?unit={$unit}")->assertNotFound();
        }
    }

    $this->actingAs($this->admin)->get('/admin/reports/missing?unit=9999')->assertNotFound();
});

it('is closed to people without a staff role', function (): void {
    $teacher = Campus::member(($this->course)('PHY 1', $this->physics), CourseRole::Teacher);

    foreach (['', '/missing', '/grades', '/inactive', '/missing/export', '/grades/export', '/inactive/export'] as $path) {
        $this->actingAs($teacher)->get("/admin/reports{$path}")->assertForbidden();
    }

    $sections = $this->get('/')->inertiaProps('navigation.sections');
    expect($sections)->toBe([]);
    $this->actingAs($this->dean)->get('/admin/reports')->assertRedirect('/admin/reports/missing');
    $items = array_column($this->get('/')->inertiaProps('navigation.sections')[0]['items'], 'href', 'key');
    expect($items['reports'])->toBe('/admin/reports');
});

it('compares the missing work of courses, the worst first', function (): void {
    $good = ($this->course)('PHY 1', $this->physics);
    $bad = ($this->course)('PHY 2', $this->physics);
    $student = Campus::member($good, CourseRole::Student);
    Campus::member($good, CourseRole::Student);
    Campus::member($bad, CourseRole::Student);
    $work = Coursework::assignment($good, ['due_at' => now()->subDay()]);
    Coursework::submission($work, $student);
    Coursework::assignment($bad, ['due_at' => now()->subDay()]);
    ($this->away)(($this->course)('NO WORK', $this->physics));

    $this->actingAs($this->dean)->get('/admin/reports/missing')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Reports::UnitMissing')
        ->where('term', $this->term->id)
        ->where('terms', [['id' => $this->term->id, 'name' => 'Autumn']])
        ->where('calculatedAt', now()->toIso8601String())
        ->has('units', 2)
        ->has('rows', 2)
        ->where('rows.0.code', 'PHY 2')
        ->where('rows.1', ['id' => $good->id, 'code' => 'PHY 1', 'title' => 'PHY 1', 'students' => 2, 'activities' => 1, 'expected' => 2, 'missing' => 1, 'behind' => 1, 'url' => "/courses/{$good->id}/reports/missing"]));
    $this->get("/courses/{$good->id}/reports/missing")->assertOk();
});

it('expects work only from students whose own date has passed', function (): void {
    $course = ($this->course)('PHY 1', $this->physics);
    [$first, $second] = [Campus::member($course, CourseRole::Student), Campus::member($course, CourseRole::Student)];
    Campus::member($course, CourseRole::Student);
    $work = Coursework::assignment($course, ['due_at' => now()->subDay()]);
    Coursework::extension($work, $first, now()->addDay());
    Coursework::extension($work, $second, now()->addDay());
    DB::table('grade_entries')->insert(['grade_item_id' => DB::table('grade_items')->where('content_item_id', $work->id)->value('id'), 'user_id' => $second->id, 'is_excluded' => true, 'excluded_reason' => 'Was ill']);

    $this->actingAs($this->dean)->get('/admin/reports/missing')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('rows.0.students', 3)
        ->where('rows.0.expected', 1)
        ->where('rows.0.missing', 1)
        ->where('rows.0.behind', 1));
});

it('takes the present term unless another one is chosen', function (): void {
    $old = AcademicTerm::factory()->createOne(['starts_on' => '2026-02-01', 'ends_on' => '2026-06-30']);

    foreach (['NOW' => $this->term->id, 'OLD' => $old->id, 'NONE' => null] as $code => $term) {
        $course = ($this->course)($code, $this->physics, ['term_id' => $term]);
        ($this->away)($course);
        Coursework::assignment($course, ['due_at' => now()->subDay()]);
    }

    expect(listed($this->dean, '/admin/reports/missing'))->toBe(['NOW'])
        ->and(listed($this->dean, "/admin/reports/missing?term={$old->id}"))->toBe(['OLD'])
        ->and(listed($this->dean, '/admin/reports/missing?term=0'))->toBe(['NONE']);
    DB::table('courses')->update(['term_id' => null]);
    DB::table('academic_terms')->delete();
    Cache::flush();
    expect(listed($this->dean, '/admin/reports/missing'))->toHaveCount(3);
});

it('gives the same numbers for a course as its own report', function (RoundingMode $mode, TotalKind $kind): void {
    $course = ($this->course)('PHY 1', $this->physics);
    $root = Marks::root($course);
    $column = Marks::column($root, 'Exam', 1000);
    DB::table('letter_schemes')->update(['rounding_mode' => $mode->value]);
    $students = array_map(fn (float $mark): int => Marks::student($course, [[$column, $mark]]), [494.9, 495, 499.999, 500, 505, 895]);
    Marks::student($course, []);
    Marks::total($students[0], $root);

    $many = resolve(CourseSpreads::class)->byCourse(resolve(CourseSets::class)->one($course->id), $kind)[0];
    $one = resolve(Spread::class)->of(resolve(ClassMarks::class)->total($course->id, $kind) ?? throw new LogicException);

    expect([$many->students, $many->marked, $many->passed])->toBe([$one->students, $one->marked, $one->passed])
        ->and($many->average)->toEqualWithDelta((float) $one->average, 0.0001)
        ->and($many->median)->toEqualWithDelta((float) $one->median, 0.0001);
})->with(RoundingMode::cases())->with(TotalKind::cases());

it('compares grades, the lowest average first', function (): void {
    foreach (['LOW' => 30, 'HIGH' => 90, 'NONE' => null] as $code => $mark) {
        $root = Marks::root(($this->course)($code, $this->physics));
        $column = Marks::column($root, 'Exam', 100);
        Marks::total(Marks::student(Course::query()->where('code', $code)->sole(), [[$column, $mark]]), $root);
    }

    $this->actingAs($this->dean)->get('/admin/reports/grades')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Reports::UnitGrades')
        ->has('rows', 2)
        ->where('rows.0.code', 'LOW')->where('rows.0.average', 30)->where('rows.0.passed', 0)
        ->where('rows.1.passed', 1));
    // The final total counts the empty column of the third course as 0.
    expect(listed($this->dean, '/admin/reports/grades?total=final'))->toBe(['NONE', 'LOW', 'HIGH']);
});

it('lists inactive students of running courses, with an account page only where the reader may open it', function (): void {
    $physics = ($this->course)('PHY 1', $this->physics);
    $science = ($this->course)('SCI 1', $this->science);
    $own = User::factory()->createOne(['home_org_unit_id' => $this->physics->id]);
    $guest = User::factory()->createOne(['home_org_unit_id' => $this->law->id]);
    $busy = User::factory()->createOne(['home_org_unit_id' => $this->physics->id]);
    ($this->away)($physics, $own);
    ($this->away)($science, $own);
    ($this->away)($physics, $guest)->update(['last_accessed_at' => '2026-11-01 08:00']);
    ($this->away)($physics, $busy);
    ($this->away)($science, $busy)->update(['last_accessed_at' => now()->subDay()]);

    foreach (['HIDDEN' => ['is_visible' => false], 'ENDED' => ['ends_at' => '2026-12-01'], 'ARCHIVED' => ['archived_at' => '2026-12-01'], 'DELETED' => ['deleted_at' => '2026-12-01']] as $code => $change) {
        ($this->away)(($this->course)($code, $this->physics, $change));
    }

    $this->actingAs($this->dean)->get('/admin/reports/inactive')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Reports::UnitInactive')
        ->has('rows', 2)
        ->where('rows.0.person.id', $own->id)->where('rows.0.person.url', "/admin/users/{$own->id}")->where('rows.0.courses', 2)->where('rows.0.lastActiveAt', null)
        ->where('rows.1.person.id', $guest->id)->where('rows.1.person.url', null)
        ->where('pages.total', 2));
    $this->get("/admin/users/{$own->id}")->assertOk();
});

it('exports each report', function (): void {
    $course = ($this->course)('PHY 1', $this->physics);
    $root = Marks::root($course);
    $column = Marks::column($root, 'Exam', 100);
    Marks::total(Marks::student($course, [[$column, 80]]), $root);
    DB::table('course_members')->update(['created_at' => '2026-10-01']);
    Coursework::assignment($course, ['due_at' => now()->subDay()], points: null);
    $this->actingAs($this->dean);

    $missing = Sheet::read($this->get('/admin/reports/missing/export')->assertDownload('not-handed-in-2026-12-20.xlsx'));
    expect($missing['Work not handed in'][1])->toBe(['PHY 1', 'PHY 1', 1, 1, 1, 1, 1])->and($missing['About'][1])->toBe(['Science', '']);
    $grades = Sheet::read($this->get("/admin/reports/grades/export?unit={$this->physics->id}")->assertDownload('grades-2026-12-20.xlsx'));
    expect($grades['Grade distribution'][1])->toBe(['PHY 1', 'PHY 1', 1, 1, 80, 80, 1])->and($grades['About'][1])->toBe(['Physics · Total so far', '']);
    $inactive = Sheet::read($this->get('/admin/reports/inactive/export')->assertDownload('inactive-14d-2026-12-20.xlsx'));
    expect(array_slice($inactive['Inactive students'][1], 2))->toBe(['Never', 1]);
});

it('keeps the figures for some minutes, apart for each part of the university', function (): void {
    $course = ($this->course)('PHY 1', $this->physics);
    ($this->away)($course);
    Coursework::assignment($course, ['due_at' => now()->subDay()]);
    $this->actingAs($this->dean)->get('/admin/reports/missing');
    ($this->away)($course);

    $students = fn (string $path = ''): int => $this->get("/admin/reports/missing{$path}")->inertiaProps('rows')[0]['students'];
    expect($students())->toBe(1)->and($students("?unit={$this->physics->id}"))->toBe(2);
    $this->travel(6)->minutes();
    expect($students())->toBe(2);
});

it('makes one report at a time and asks others to come back', function (): void {
    Sleep::fake(syncWithCarbon: true);
    $lock = Cache::lock('reports:reading', 30);
    $lock->get();

    $this->actingAs($this->dean)->get('/admin/reports/inactive')->assertStatus(503)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('Reports::Busy'));
    $lock->release();
    $this->get('/admin/reports/inactive')->assertOk();
});

it('stops a report that takes too long, and lets the next one in', function (): void {
    $reader = resolve(OneAtATime::class);
    expect(fn (): mixed => $reader->run(fn (): array => DB::select("SELECT set_config('statement_timeout', '1ms', true), pg_sleep(0)") + DB::select('SELECT pg_sleep(1)')))->toThrow(ReportsBusy::class);
    expect(fn (): mixed => $reader->run(fn (): array => DB::select('SELECT nothing')))->toThrow(QueryException::class)
        ->and($reader->run(fn (): int => 1))->toBe(1);
});
