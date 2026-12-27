<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Assignments\Enums\QueueFilter;
use Modules\Assignments\Enums\SubmissionStatus;
use Modules\Assignments\Events\GradesReleased;
use Modules\Assignments\Events\WorkReturned;
use Modules\Assignments\Models\AssignmentGrade;
use Modules\Assignments\Models\AssignmentParticipantState;
use Modules\Assignments\Models\AssignmentSubmission;
use Modules\Assignments\Models\AssignmentSubmissionFile;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberStatus;
use Modules\Files\Actions\StoreUpload;
use Modules\Files\Enums\ScanStatus;
use Modules\Files\Models\File;
use Modules\Files\Models\FileBlob;
use Modules\Users\Models\User;
use Tests\Support\Campus;
use Tests\Support\Coursework;
use Tests\Support\Uploads;

beforeEach(function (): void {
    Event::fake([GradesReleased::class, WorkReturned::class]);
    $this->course = Campus::course();
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->assignment = Coursework::assignment($this->course, ['due_at' => now()]);
    $this->path = "/assignments/{$this->assignment->id}";
    $this->student = function (string $name): User {
        $student = Campus::member($this->course, CourseRole::Student);
        $student->update(['given_name' => $name, 'name_search' => mb_strtolower($name)]);

        return $student;
    };
    // One student for every state that work can be in.
    $this->fill = function (): array {
        $people = [];

        foreach (['Avin' => 'on time', 'Bawar' => 'late', 'Dilan' => 'graded', 'Hozan' => 'released', 'Lana' => 'again', 'Rebin' => 'draft', 'Sara' => 'nothing', 'Zana' => 'feedback'] as $name => $state) {
            $people[$state] = ($this->student)($name);
        }

        Coursework::submission($this->assignment, $people['on time'], ['submitted_at' => now()->subHours(3)]);
        Coursework::submission($this->assignment, $people['late'], ['submitted_at' => now()->addHour()]);
        Coursework::grade(Coursework::submission($this->assignment, $people['graded'], ['submitted_at' => now()->subHours(2)]), 15);
        Coursework::grade(Coursework::submission($this->assignment, $people['released'], ['submitted_at' => now()->subHour()]), 16, ['released_at' => now()]);
        Coursework::grade(Coursework::submission($this->assignment, $people['again'], ['submitted_at' => now()->subMinute()]), 17, ['graded_at' => now()->subDay()]);
        Coursework::submission($this->assignment, $people['draft'], ['status' => 'draft', 'submitted_at' => null]);
        Coursework::grade(Coursework::submission($this->assignment, $people['feedback'], ['submitted_at' => now()->subHours(4)]), null);

        return $people;
    };
    $this->actingAs($this->teacher)->from('/back');
});

it('shows a page of students in name order', function (): void {
    $people = ($this->fill)();
    Campus::member($this->course, CourseRole::Student, ['status' => MemberStatus::Suspended, 'status_reason' => 'staff']);
    AssignmentParticipantState::factory()->createOne(['assignment_id' => $this->assignment->id, 'student_id' => $people['late']->id]);
    $this->get("{$this->path}/submissions");

    $this->expectsDatabaseQueryCount(14);
    $response = $this->get("{$this->path}/submissions")->assertOk()->assertInertia(fn ($page) => $page
        ->component('Assignments::Queue')
        ->where('counts', ['all' => 8, 'needsGrading' => 4, 'late' => 1, 'graded' => 2, 'notReleased' => 3, 'notSubmitted' => 2])
        ->has('rows', 8)
        ->where('pages.total', 8)
        ->where('rows.0.status', 'needs_grading')
        ->where('rows.0.gradeVersion', 0)
        ->where('rows.1.lateBySeconds', 3600)
        ->where('rows.1.isLocked', true)
        ->where('rows.2.points', 15)
        ->where('rows.3.isReleased', true)
        ->where('rows.4.isResubmitted', true)
        ->where('rows.5.status', 'draft')
        ->where('rows.5.submittedAt', null)
        ->where('rows.6.status', 'not_submitted')
        ->where('rows.7.status', 'needs_grading')
        ->where('canGrade', true)
        ->where('canRelease', true));

    expect($response->inertiaProps('rows.0.url'))->toBe("{$this->path}/submissions/{$people['on time']->id}");
});

it('agrees with the counts and with each row in every filter', function (bool $hasPoints, bool $collectsWork): void {
    if (! $hasPoints) {
        $this->assignment = Coursework::assignment($this->course, ['due_at' => now()], null);
        $this->path = "/assignments/{$this->assignment->id}";
    }

    ($this->fill)();
    $this->assignment->update(['accepts_files' => $collectsWork]);
    $counts = $this->get("{$this->path}/submissions")->inertiaProps('counts');

    foreach (QueueFilter::cases() as $filter) {
        $rows = $this->get("{$this->path}/submissions?filter={$filter->value}")->inertiaProps('rows');

        expect($rows)->toHaveCount($counts[Str::camel($filter->value)], $filter->value);

        foreach ($rows as $row) {
            expect(match ($filter) {
                QueueFilter::All => true,
                QueueFilter::NeedsGrading, QueueFilter::Graded => $row['status'] === $filter->value,
                QueueFilter::Late => $row['lateBySeconds'] > 0,
                QueueFilter::NotReleased => $row['gradeVersion'] > 0 && ! $row['isReleased'],
                QueueFilter::NotSubmitted => in_array($row['status'], ['draft', 'not_submitted'], true),
            })->toBeTrue("{$filter->value}: {$row['name']} is {$row['status']}");
        }
    }
})->with(['points' => true, 'feedback only' => false], ['handed in' => true, 'on paper' => false]);

it('sorts by when work came in, and searches', function (): void {
    $people = ($this->fill)();
    $names = fn (string $query): array => array_map(
        fn (array $row): string => explode(' ', $row['name'])[0],
        $this->get("{$this->path}/submissions?{$query}")->inertiaProps('rows'),
    );

    expect($names('sort=submitted'))->toHaveCount(8)
        ->and(array_slice($names('sort=submitted'), 0, 6))->toBe(['Zana', 'Avin', 'Dilan', 'Hozan', 'Lana', 'Bawar'])
        ->and($names('sort=submitted&search=lana'))->toBe(['Lana'])
        ->and($names('search=lana'))->toBe(['Lana'])
        ->and($names('sort=submitted&page=2'))->toBe([]);

    $this->get("{$this->path}/submissions/{$people['graded']->id}?sort=submitted")->assertInertia(fn ($page) => $page
        ->where('position', 3)
        ->where('nextUrl', "{$this->path}/submissions/{$people['released']->id}?sort=submitted"));
});

it('saves the boxes of the table and says which it could not', function (): void {
    [$avin, $bawar, $dilan] = [($this->student)('Avin'), ($this->student)('Bawar'), ($this->student)('Dilan')];
    Coursework::grade(Coursework::submission($this->assignment, $dilan), 15, ['feedback_html' => '<p>Kept</p>']);

    $this->put("{$this->path}/grades", ['rows' => [
        ['studentId' => $avin->id, 'version' => 0, 'points' => '17'],
        ['studentId' => $bawar->id, 'version' => 0, 'points' => '170'],
        ['studentId' => $dilan->id, 'version' => 1, 'points' => null],
        ['studentId' => $this->teacher->id, 'version' => 0, 'points' => '20'],
    ]])->assertSessionHasErrors(["rows.{$bawar->id}" => __('assignments.points.range', ['max' => '20'])]);

    expect(AssignmentGrade::query()->orderBy('student_id')->get()->map(fn (AssignmentGrade $grade): array => [$grade->student_id, $grade->final_points, $grade->feedback_html])->all())
        ->toBe([[$avin->id, 17.0, null], [$dilan->id, null, '<p>Kept</p>']]);
});

it('releases the grades of everyone or of some', function (): void {
    $people = ($this->fill)();
    $student = $people['graded'];

    $this->post("{$this->path}/releases", ['studentIds' => [$student->id]])->assertRedirect('/back');
    expect($this->get("{$this->path}/submissions")->inertiaProps('counts.notReleased'))->toBe(2);

    $this->assignment->update(['notify_students_default' => false]);
    $this->post("{$this->path}/releases");
    $this->post("{$this->path}/releases");
    expect($this->get("{$this->path}/submissions")->inertiaProps('counts.notReleased'))->toBe(0);
    Event::assertDispatchedTimes(GradesReleased::class, 1);

    $this->actingAs(Campus::member($this->course, CourseRole::Assistant))->post("{$this->path}/releases")->assertForbidden();
});

it('locks and unlocks work', function (): void {
    $student = ($this->student)('Avin');
    $locked = fn (): bool => AssignmentParticipantState::query()->isLocked($this->assignment->id, $student->id);

    $this->put("{$this->path}/locks", ['studentIds' => [$student->id, $this->teacher->id]])->assertRedirect('/back');
    expect($locked())->toBeTrue()->and(AssignmentParticipantState::query()->count())->toBe(1);

    $this->delete("{$this->path}/locks", ['studentIds' => [$student->id]]);
    expect($locked())->toBeFalse();

    $this->put("{$this->path}/locks", ['studentIds' => [$this->teacher->id]])->assertRedirect('/back');
});

it('gives work back so that it can be corrected', function (): void {
    $people = ($this->fill)();
    $student = $people['graded'];

    $this->post("{$this->path}/returns", ['studentIds' => [$student->id, $people['draft']->id]])->assertSessionHasNoErrors();
    expect(AssignmentSubmission::query()->where('student_id', $student->id)->sole()->only('status', 'version'))->toBe(['status' => SubmissionStatus::Draft, 'version' => 2]);
    Event::assertDispatched(fn (WorkReturned $event): bool => $event->studentIds === [$student->id]);

    $this->post("{$this->path}/returns", ['studentIds' => [$people['nothing']->id]])->assertSessionHasNoErrors();
    Event::assertDispatchedTimes(WorkReturned::class, 1);

    $this->assignment->update(['require_submit' => false]);
    $this->post("{$this->path}/returns", ['studentIds' => [$student->id]])->assertSessionHasErrors(['studentIds' => __('assignments.return.not_needed')]);
    $this->assignment->update(['due_at' => now()->subDay(), 'cutoff_at' => now()->subHour()]);
    $this->post("{$this->path}/returns", ['studentIds' => [$student->id]])->assertSessionHasErrors(['studentIds' => __('assignments.return.closed')]);
});

it('downloads everything that was handed in as one archive', function (): void {
    Storage::fake('local');
    $student = ($this->student)('شڤان');
    $student->update(['student_number' => '20231734']);

    $other = ($this->student)('Bawar');
    $other->update(['student_number' => null]);

    $upload = fn (string $name, string $text): string => resolve(StoreUpload::class)->handle(Uploads::make($name, $text), $student->id)->id;
    $submission = Coursework::submission($this->assignment, $student, ['online_text' => '<p>سڵاو</p>']);
    $draft = Coursework::submission($this->assignment, $other, ['status' => 'draft', 'submitted_at' => null]);

    foreach ([[$submission, 'report.txt', 'one'], [$submission, 'report.txt', 'two'], [$submission, 'virus.txt', 'bad'], [$draft, 'draft.txt', 'draft']] as $position => [$owner, $name, $text]) {
        AssignmentSubmissionFile::factory()->createOne(['file_id' => $upload($name, $text), 'submission_id' => $owner->id, 'position' => $position]);
    }

    File::query()->where('name', 'virus.txt')->sole()->blob->update(['scan_status' => ScanStatus::Infected]);

    $response = $this->get("{$this->path}/submissions/download")->assertOk();
    $path = (string) tempnam(sys_get_temp_dir(), 'zip');
    file_put_contents($path, $response->streamedContent());
    $zip = new ZipArchive;
    $zip->open($path);

    $entries = [];

    for ($index = 0; $index < $zip->numFiles; $index++) {
        $entries[$zip->getNameIndex($index)] = $zip->getFromIndex($index);
    }

    $folder = "{$student->refresh()->given_name} {$student->father_name}";
    expect(array_values($entries))->toBe(['<!doctype html><meta charset="utf-8"><p>سڵاو</p>', 'one', 'two'])
        ->and(array_keys($entries))->each->toContain($folder, '20231734')
        ->and($response->headers->get('Content-Disposition'))->toContain('.zip');
});

it('says why there is no archive', function (): void {
    $this->get("{$this->path}/submissions/download")->assertSessionHasErrors(['download' => __('assignments.download.empty')]);

    $student = ($this->student)('Avin');
    $student->update(['student_number' => null]);

    $submission = Coursework::submission($this->assignment, $student);
    $file = File::factory()->for(FileBlob::factory()->state(['size_bytes' => 5 * 1024 ** 3]), 'blob')->createOne();
    AssignmentSubmissionFile::factory()->createOne(['file_id' => $file->id, 'submission_id' => $submission->id]);
    $this->get("{$this->path}/submissions/download")->assertSessionHasErrors(['download' => __('assignments.download.too_big')]);
});

it('keeps the queue from students', function (): void {
    $this->actingAs(($this->student)('Avin'));

    $this->get("{$this->path}/submissions")->assertForbidden();
    $this->get("{$this->path}/submissions/download")->assertForbidden();
    $this->put("{$this->path}/grades", ['rows' => [['studentId' => 1, 'version' => 0, 'points' => '1']]])->assertForbidden();
    $this->put("{$this->path}/locks", ['studentIds' => [1]])->assertForbidden();
});
