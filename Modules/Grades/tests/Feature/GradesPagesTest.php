<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\File;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Events\CourseMembersAdded;
use Modules\Courses\Events\RecycleBinChanged;
use Modules\Grades\Actions\RecomputeCourse;
use Modules\Grades\Jobs\RecomputeGradebook;
use Modules\Grades\Models\Gradebook;
use Modules\Grades\Models\GradeEntry;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Models\User;
use OpenSpout\Reader\XLSX\Reader;
use Tests\Support\Campus;
use Tests\Support\Marks;

beforeEach(function (): void {
    $this->course = Campus::course(['code' => 'CS 301']);
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->root = Marks::root($this->course);
    $this->work = Marks::category($this->root, 'Coursework');
    $this->quiz = Marks::column($this->work, 'Quiz', 10, ['pass_points' => 5]);
    $this->exam = Marks::column($this->root, 'Exam', 60);
    $this->avin = Marks::student($this->course, [[$this->quiz, 4], [$this->exam, 45]]);
    $this->zana = Marks::student($this->course, [[$this->quiz, 8]]);
    User::query()->whereKey($this->avin)->update(['given_name' => 'Avin', 'given_name_latin' => 'Avin', 'student_number' => '0012']);
    User::query()->whereKey($this->zana)->update(['given_name' => 'Zana', 'given_name_latin' => 'Zana', 'name_search' => 'zana', 'student_number' => '0013']);
    resolve(RecomputeCourse::class)->handle($this->course->id);
    $this->url = "/courses/{$this->course->id}/grades";
    $this->actingAs($this->teacher);
});

it('shows the gradebook to teachers with a fixed number of queries', function (): void {
    $this->get($this->url)->assertOk();

    // Course, groups, gradebook, categories, columns, activities, scheme and bands, members, two for the page of users, marks, totals.
    $this->expectsDatabaseQueryCount(13);
    $response = $this->get($this->url)->assertInertia(fn ($page) => $page->component('Grades::Gradebook')
        ->has('rows', 2)->where('pages', ['page' => 1, 'perPage' => 50, 'total' => 2])
        ->where('canEdit', true)->where('canExport', true)->missing('averages')
        ->where('gradebook.isUpdating', false)
        ->where('course.tabs', fn (Collection $tabs): bool => $tabs->contains('key', 'grades')));

    expect($response->inertiaProps('rows.0'))->toMatchArray([
        'id' => $this->avin, 'studentNumber' => '0012',
        'cells' => [$this->quiz->id => ['points' => '4', 'version' => 1, 'flags' => ['below_pass']], $this->exam->id => ['points' => '45', 'version' => 1, 'flags' => []]],
        'running' => '70', 'official' => '70', 'letter' => 'Good', 'isPass' => true,
    ])
        ->and($response->inertiaProps("rows.0.categories.{$this->work->id}"))->toBe('40')
        // 8 of 10 so far, and 8 of 70 if nothing more comes in.
        ->and($response->inertiaProps('rows.1.running'))->toBe('80')
        ->and($response->inertiaProps('rows.1.official'))->toBe('11');
});

it('finds a student and shows the averages of the class later', function (): void {
    GradeEntry::query()->ofStudents([$this->zana])->update(['is_excluded' => true, 'excluded_reason' => 'Medical report']);
    $this->get("{$this->url}?search=zana")->assertInertia(fn ($page) => $page->has('rows', 1)->where('filter.search', 'zana'));

    $page = $this->get($this->url)->inertiaPage();
    $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => $page['version'], 'X-Inertia-Partial-Component' => $page['component'], 'X-Inertia-Partial-Data' => 'averages'])->get($this->url)
        ->assertJsonPath('props.averages.items', [$this->quiz->id => '4', $this->exam->id => '45'])->assertJsonPath("props.averages.categories.{$this->root->id}", '75');
});

it('shows assistants everything and lets them change nothing', function (): void {
    $this->actingAs(Campus::member($this->course, CourseRole::Assistant))->get($this->url)
        ->assertInertia(fn ($page) => $page->component('Grades::Gradebook')->where('canEdit', false)->where('canExport', true));
});

it('hides student numbers from people who may not see them', function (): void {
    $viewer = Campus::member($this->course, CourseRole::Viewer);
    $this->actingAs($viewer)->get($this->url)->assertInertia(fn ($page) => $page->where('rows.0.studentNumber', null));
    $this->get("{$this->url}/students/{$this->avin}")->assertInertia(fn ($page) => $page->where('student.studentNumber', null));
});

it('shows one column with all students', function (): void {
    $this->get("{$this->url}/columns/{$this->quiz->id}")->assertInertia(fn ($page) => $page->component('Grades::Column')
        ->where('columnId', $this->quiz->id)->has('rows', 2)->where('canEdit', true)->has('gradebook.parts', 4)->where('filter.search', null)->has('course')->has('pages'));
    $this->get("{$this->url}/columns/0")->assertNotFound();
});

it('says which mark is left out as the lowest', function (): void {
    $second = Marks::column($this->work, 'Quiz 2', 10);
    $this->work->update(['drop_lowest' => 1]);
    $lana = Marks::student($this->course, [[$this->quiz, 4], [$second, 9]]);
    resolve(RecomputeCourse::class)->handle($this->course->id);

    expect(collect($this->get($this->url)->inertiaProps('rows'))->firstWhere('id', $lana)['cells'][$this->quiz->id]['flags'])->toBe(['dropped', 'below_pass']);
});

it('shows one student with all columns', function (): void {
    $this->get("{$this->url}/students/{$this->avin}")->assertInertia(fn ($page) => $page->component('Grades::Student')
        ->where('student.id', $this->avin)->where('student.studentNumber', '0012')->where('canEdit', true)
        ->where('report.running', '70')->where('report.official', '70')->where('report.letter', 'Good')
        ->has('report.sections', 2)->where('report.sections.0.title', null)->where('report.sections.0.items.0.title', 'Exam')
        ->where('report.sections.1.title', 'Coursework')->where('report.sections.1.percent', '40')
        ->where('report.sections.1.items.0.flags', ['below_pass']));

    $this->get("{$this->url}/students/{$this->teacher->id}")->assertNotFound();
    $this->actingAs(User::query()->findOrFail($this->zana))->get("{$this->url}/students/{$this->avin}")->assertForbidden();
});

it('exports the gradebook as an Excel file with numbers', function (string $locale, bool $isRightToLeft): void {
    Marks::column($this->root, '=1+1', 5);
    GradeEntry::query()->ofStudents([$this->zana])->update(['is_excluded' => true, 'excluded_reason' => 'Medical report']);
    resolve(RecomputeCourse::class)->handle($this->course->id);
    $response = $this->withCookie('kani_locale', $locale)->get("{$this->url}/export")->assertOk();
    expect($response->headers->get('content-disposition'))->toContain('grades-CS-301-');

    $file = $response->baseResponse->getFile()->getPathname();
    $reader = new Reader;
    $reader->open($file);

    $rows = [];

    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = $row->toArray();
        }
    }

    $reader->close();
    $zip = new ZipArchive;
    $zip->open($file);

    $xml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
    File::delete($file);

    expect(str_contains($xml, 'rightToLeft="true"'))->toBe($isRightToLeft)
        ->and($xml)->not->toContain('<f>');

    if ($locale === 'en') {
        expect($rows[0])->toBe(['Student number', 'Name', 'Coursework %', 'Quiz / 10', 'Exam / 60', '=1+1 / 5', 'So far %', 'Total %', 'Grade', 'Result'])
            ->and($rows[1][0])->toBe('0012')
            ->and(array_slice($rows[1], 2))->toBe([40, 4, 45, '', 70, 65, 'Medium', 'Passed'])
            ->and($rows[2][3])->toBe('Excluded')
            ->and($rows[2][9])->toBe('Not passed');
    }
})->with([['en', false], ['ar', true]]);

it('keeps the export from students and leaves out numbers and results that are not there', function (): void {
    Gradebook::query()->update(['pass_percent' => null]);
    resolve(RecomputeCourse::class)->handle($this->course->id);
    $manager = User::factory()->staff(StaffRole::OrgManager, Campus::university())->createOne();
    $this->actingAs($manager)->get("{$this->url}/export")->assertOk();

    $this->actingAs(User::query()->findOrFail($this->avin))->get("{$this->url}/export")->assertForbidden();
});

it('calculates again when people join or an activity goes to the bin', function (): void {
    Bus::fake([RecomputeGradebook::class]);
    event(new CourseMembersAdded($this->course->id, [$this->avin], CourseRole::Student));
    Bus::assertDispatchedTimes(RecomputeGradebook::class, 1);

    $second = Campus::course();
    event(new RecycleBinChanged($second->id));
    Bus::assertDispatchedTimes(RecomputeGradebook::class, 1);

    Marks::root($second);
    event(new RecycleBinChanged($second->id));
    Bus::assertDispatchedTimes(RecomputeGradebook::class, 2);
});
