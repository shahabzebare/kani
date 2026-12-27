<?php

declare(strict_types=1);

use Modules\Courses\Enums\CourseRole;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Models\User;
use Tests\Support\Campus;

beforeEach(function (): void {
    $this->university = Campus::university();
    $this->unit = OrgUnit::factory()->under($this->university)->createOne();
    $this->other = OrgUnit::factory()->under($this->university)->createOne();
    $this->course = Campus::course(['org_unit_id' => $this->unit->id]);
    $this->url = "/courses/{$this->course->id}/reports";
});

it('opens for those who can already see the marks and work', function (Closure $person, int $status): void {
    $user = $person->call($this);

    foreach (['missing', 'grades', 'inactive', 'missing/export', 'grades/export', 'inactive/export'] as $page) {
        $this->actingAs($user)->get("{$this->url}/{$page}")->assertStatus($status);
    }

    $redirect = $this->get($this->url)->assertStatus($status === 200 ? 302 : $status);

    if ($status === 200) {
        $redirect->assertRedirect("{$this->url}/missing");
    }
})->with([
    'teacher' => [fn (): User => Campus::member($this->course, CourseRole::Teacher), 200],
    'assistant' => [fn (): User => Campus::member($this->course, CourseRole::Assistant), 200],
    'head of the unit' => [fn (): User => User::factory()->staff(StaffRole::OrgManager, $this->unit)->createOne(), 200],
    'viewer of the university' => [fn (): User => User::factory()->staff(StaffRole::OrgViewer, $this->university)->createOne(), 200],
    'student' => [fn (): User => Campus::member($this->course, CourseRole::Student), 403],
    'head of another unit' => [fn (): User => User::factory()->staff(StaffRole::OrgManager, $this->other)->createOne(), 404],
    'teacher of another course' => [fn (): User => Campus::member(Campus::course(), CourseRole::Teacher), 404],
]);

it('asks for a sign-in', function (): void {
    $this->get("{$this->url}/missing")->assertRedirect('/login');
    $this->get('/admin/reports')->assertRedirect('/login');
});
