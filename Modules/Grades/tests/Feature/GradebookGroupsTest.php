<?php

declare(strict_types=1);

use Modules\Courses\Enums\CourseRole;
use Modules\Grades\Actions\RecomputeCourse;
use Modules\Users\Models\User;
use OpenSpout\Reader\XLSX\Reader;
use Tests\Support\Campus;
use Tests\Support\Marks;

beforeEach(function (): void {
    $this->course = Campus::course();
    $root = Marks::root($this->course);
    $this->exam = Marks::column($root, 'Exam', 60);
    $this->avin = Marks::student($this->course, [[$this->exam, 45]]);
    $this->zana = Marks::student($this->course, [[$this->exam, 15]]);
    resolve(RecomputeCourse::class)->handle($this->course->id);
    $this->lab = Campus::group($this->course, 'Lab 1', User::query()->findOrFail($this->avin));
    $this->url = "/courses/{$this->course->id}/grades";
    $this->actingAs(Campus::member($this->course, CourseRole::Teacher));
});

it('shows the gradebook and one column for one group', function (): void {
    foreach ([$this->url, "{$this->url}/columns/{$this->exam->id}"] as $url) {
        $this->get("{$url}?group={$this->lab->id}")->assertInertia(fn ($page) => $page
            ->has('rows', 1)->where('rows.0.id', $this->avin)->where('pages.total', 1)
            ->where('filter.group', $this->lab->id)->where('groups.selected', $this->lab->id));
        $this->get("{$url}?group=0")->assertInertia(fn ($page) => $page->has('rows', 1)->where('rows.0.id', $this->zana));
        $this->get($url)->assertInertia(fn ($page) => $page->has('rows', 2)->where('filter.group', null));
    }
});

it('shows the averages of the group', function (): void {
    $page = $this->get($this->url)->inertiaPage();
    $average = fn (string $query): string => $this->get($this->url.$query, [
        'X-Inertia' => 'true', 'X-Inertia-Version' => $page['version'], 'X-Inertia-Partial-Component' => $page['component'], 'X-Inertia-Partial-Data' => 'averages',
    ])->json("props.averages.items.{$this->exam->id}");

    expect($average(''))->toBe('30')->and($average("?group={$this->lab->id}"))->toBe('45');
});

it('exports one group', function (): void {
    $rows = function (string $query): int {
        $reader = new Reader;
        $reader->open($this->get("{$this->url}/export{$query}")->assertOk()->baseResponse->getFile()->getPathname());

        $count = 0;

        foreach ($reader->getSheetIterator() as $sheet) {
            $count += iterator_count($sheet->getRowIterator());
        }

        $reader->close();

        return $count;
    };

    expect($rows('') - $rows("?group={$this->lab->id}"))->toBe(1);

    $this->lab->delete();
    $this->get("{$this->url}/export?group={$this->lab->id}")->assertNotFound();
});
