<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;
use Modules\Assignments\Models\AssignmentGrade;
use Modules\Assignments\Models\AssignmentSubmissionFile;
use Modules\Courses\Enums\CourseRole;
use Modules\Files\Actions\StoreUpload;
use Modules\Users\Models\User;
use Tests\Support\Campus;
use Tests\Support\Coursework;
use Tests\Support\Uploads;

beforeEach(function (): void {
    $this->course = Campus::course();
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->assignment = Coursework::assignment($this->course, ['due_at' => now()]);
    $this->path = "/assignments/{$this->assignment->id}";
    [$this->avin, $this->bawar, $this->dilan] = array_map(function (string $name): User {
        $student = Campus::member($this->course, CourseRole::Student);
        $student->update(['given_name' => $name, 'name_search' => mb_strtolower($name)]);

        return $student;
    }, ['Avin', 'Bawar', 'Dilan']);
    $this->lab = Campus::group($this->course, 'Lab 1', $this->avin, $this->dilan, $this->teacher);
    $this->actingAs($this->teacher)->from('/back');
});

it('shows and counts the work of one group', function (): void {
    Coursework::submission($this->assignment, $this->avin);
    Coursework::submission($this->assignment, $this->bawar);

    $this->get("{$this->path}/submissions?group={$this->lab->id}")->assertInertia(fn ($page) => $page
        ->has('rows', 2)->where('rows.0.studentId', $this->avin->id)->where('rows.1.studentId', $this->dilan->id)
        ->where('counts.all', 2)->where('counts.needsGrading', 1)
        ->where('filter.group', $this->lab->id)->where('groups.selected', $this->lab->id)->where('groups.groups.0.isOwn', true)
        ->where('rows.0.url', "{$this->path}/submissions/{$this->avin->id}?group={$this->lab->id}"));
    $this->get("{$this->path}/submissions?group=0")->assertInertia(fn ($page) => $page->has('rows', 1)->where('rows.0.studentId', $this->bawar->id));
    // The group is gone, so everyone is back.
    $this->get("{$this->path}/submissions?group=999999")->assertInertia(fn ($page) => $page->has('rows', 3)->where('filter.group', null));
});

it('stays in the group while grading', function (): void {
    foreach ([$this->avin, $this->bawar, $this->dilan] as $student) {
        Coursework::submission($this->assignment, $student);
    }

    $query = "?group={$this->lab->id}";
    $address = fn (User $student): string => "{$this->path}/submissions/{$student->id}{$query}";

    $this->get($address($this->avin))->assertInertia(fn ($page) => $page->where('total', 2)->where('nextUrl', $address($this->dilan))->where('queueUrl', "{$this->path}/submissions{$query}"));
    $this->put($address($this->avin), ['version' => 0, 'points' => '9', 'next' => true])->assertRedirect($address($this->dilan));
    $this->put($address($this->dilan), ['version' => 0, 'points' => '9', 'next' => true])->assertRedirect("{$this->path}/submissions{$query}");
});

it('releases the grades of one group', function (): void {
    foreach ([$this->avin, $this->bawar] as $student) {
        Coursework::grade(Coursework::submission($this->assignment, $student), 15);
    }

    $this->post("{$this->path}/releases", ['group' => $this->lab->id])->assertRedirect('/back');
    expect(AssignmentGrade::query()->whereNotNull('released_at')->pluck('student_id')->all())->toBe([$this->avin->id]);

    // Never everyone by mistake, when somebody deleted the group in the meantime.
    $this->lab->delete();
    $this->post("{$this->path}/releases", ['group' => $this->lab->id])->assertNotFound();
    $this->get("{$this->path}/submissions/download?group={$this->lab->id}")->assertNotFound();
    expect(AssignmentGrade::query()->whereNull('released_at')->count())->toBe(1);
});

it('downloads the work of one group', function (): void {
    Storage::fake('local');

    foreach ([[$this->avin, 'avin.txt'], [$this->bawar, 'bawar.txt']] as [$student, $name]) {
        $submission = Coursework::submission($this->assignment, $student);
        $file = resolve(StoreUpload::class)->handle(Uploads::make($name, $name), $student->id);
        AssignmentSubmissionFile::factory()->createOne(['file_id' => $file->id, 'submission_id' => $submission->id]);
    }

    $path = (string) tempnam(sys_get_temp_dir(), 'zip');
    file_put_contents($path, $this->get("{$this->path}/submissions/download?group={$this->lab->id}")->assertOk()->streamedContent());
    $zip = new ZipArchive;
    $zip->open($path);

    expect($zip->numFiles)->toBe(1)->and($zip->getFromIndex(0))->toBe('avin.txt');
});
