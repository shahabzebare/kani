<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Modules\Assignments\Enums\SubmissionStatus;
use Modules\Assignments\Events\WorkSubmitted;
use Modules\Assignments\Models\AssignmentParticipantState;
use Modules\Assignments\Models\AssignmentSubmission;
use Modules\Assignments\Models\AssignmentSubmissionFile;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\ContentItem;
use Modules\Files\Contracts\FileLibrary;
use Modules\Files\Models\File;
use Modules\Files\Models\FileBlob;
use Modules\Grades\Models\GradeItem;
use Tests\Support\Campus;
use Tests\Support\Coursework;

beforeEach(function (): void {
    Event::fake([WorkSubmitted::class]);
    $this->course = Campus::course();
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->student = Campus::member($this->course, CourseRole::Student);
    $this->actingAs($this->student)->from('/back');
});

it('shows a student what to do', function (): void {
    $assignment = Coursework::assignment($this->course, ['instructions' => '<p>Map it.</p>', 'late_penalty_enabled' => true]);
    Coursework::lateRules([], [1440 => 5], 50);
    $this->get("/assignments/{$assignment->id}");

    $this->expectsDatabaseQueryCount(11);
    $this->get("/assignments/{$assignment->id}")->assertOk()->assertInertia(fn ($page) => $page
        ->component('Assignments::Show')
        ->where('assignment.title', 'ER to tables')
        ->where('assignment.maxPoints', 20)
        ->where('assignment.lateRules.steps.0.percent', 5)
        ->where('instructions', '<p>Map it.</p>')
        ->where('own.submission', null)
        ->where('own.grade', null)
        ->where('own.refusal', null)
        ->where('own.statement', __('assignments.statement'))
        ->where('grading', null)
        ->where('editUrl', null));
});

it('hides the instructions until the opening time when the teacher wants that', function (): void {
    $assignment = Coursework::assignment($this->course, ['instructions' => '<p>Secret</p>', 'opens_at' => now()->addHour(), 'always_show_instructions' => false]);
    $path = "/assignments/{$assignment->id}";

    $this->get($path)->assertInertia(fn ($page) => $page->where('showsInstructions', false)->where('instructions', null)->where('own.refusal', __('assignments.refused.not_open')));
    $this->actingAs($this->teacher)->get($path)->assertInertia(fn ($page) => $page->where('instructions', '<p>Secret</p>')->where('own', null)->where('grading.counts.all', 1)->where('editUrl', "{$path}/edit"));
    $this->travel(1)->hours();
    $this->actingAs($this->student)->get($path)->assertInertia(fn ($page) => $page->where('instructions', '<p>Secret</p>')->where('own.refusal', null));
});

it('keeps a draft, then hands the work in with a receipt', function (): void {
    $assignment = Coursework::assignment($this->course, ['accepts_text' => true]);
    $path = "/assignments/{$assignment->id}/submission";
    $file = Coursework::upload($this->student);

    $this->put($path, ['version' => 0, 'text' => '<p>My two words</p>', 'fileIds' => [$file]])->assertSessionHasNoErrors()->assertRedirect("/assignments/{$assignment->id}");

    $draft = AssignmentSubmission::query()->sole();
    expect($draft->only('status', 'word_count', 'version', 'submitted_at'))->toBe(['status' => SubmissionStatus::Draft, 'word_count' => 3, 'version' => 1, 'submitted_at' => null]);
    Event::assertNotDispatched(WorkSubmitted::class);

    $this->put($path, ['version' => 1, 'text' => '<p>Done</p>', 'fileIds' => [$file], 'submit' => true])->assertSessionHasErrors('acceptStatement');
    $this->put($path, ['version' => 1, 'text' => '<p>Done</p>', 'fileIds' => [$file], 'submit' => true, 'acceptStatement' => true])->assertSessionHasNoErrors();

    $submission = $draft->refresh();
    $row = DB::table('assignment_submissions')->sole();
    expect($submission->isSubmitted())->toBeTrue()
        ->and($row->submitted_by)->toBe($this->student->id)
        ->and($row->statement_locale)->toBe('en')
        ->and($row->statement_accepted_at)->not->toBeNull();

    $receipt = $this->get("/assignments/{$assignment->id}")->inertiaProps('own.submission.receiptCode');
    expect($receipt)->toMatch('/^KN-[0-9A-HJKMNP-TV-Z]{4}-[0-9A-HJKMNP-TV-Z]{4}$/');
    Event::assertDispatched(fn (WorkSubmitted $event): bool => $event->receiptCode === $receipt && $event->lateBySeconds === 0 && ! $event->notifyGraders);

    $this->put($path, ['version' => 2, 'fileIds' => [$file]])->assertSessionHasErrors(['submission' => __('assignments.refused.submitted')]);
    $this->delete($path)->assertSessionHasErrors('submission');
});

it('says how late the work is, and tells graders who asked', function (string $notify, bool $late, bool $told): void {
    $assignment = Coursework::assignment($this->course, ['due_at' => $late ? now()->subHours(26) : null, 'notify_graders' => $notify, 'require_statement' => false]);

    $this->put("/assignments/{$assignment->id}/submission", ['version' => 0, 'fileIds' => [Coursework::upload($this->student)], 'submit' => true])->assertSessionHasNoErrors();

    Event::assertDispatched(fn (WorkSubmitted $event): bool => $event->lateBySeconds === ($late ? 26 * 3600 : 0) && $event->notifyGraders === $told);
    expect($this->get("/assignments/{$assignment->id}")->inertiaProps('own.submission.lateBySeconds'))->toBe($late ? 26 * 3600 : 0);
})->with([
    'none' => ['none', true, false],
    'late, on time' => ['late', false, false],
    'late, late' => ['late', true, true],
    'all' => ['all', false, true],
]);

it('hands work in with every save when there is no submit button', function (): void {
    $assignment = Coursework::assignment($this->course, ['require_submit' => false, 'require_statement' => false]);
    $path = "/assignments/{$assignment->id}/submission";

    $this->put($path, ['version' => 0, 'fileIds' => [Coursework::upload($this->student)]])->assertSessionHasNoErrors();
    $this->put($path, ['version' => 1, 'fileIds' => [Coursework::upload($this->student)]])->assertSessionHasNoErrors();

    expect(AssignmentSubmission::query()->sole()->only('status', 'version'))->toBe(['status' => SubmissionStatus::Submitted, 'version' => 2]);
});

it('replaces and reorders files, and deletes those that were taken out', function (): void {
    $assignment = Coursework::assignment($this->course);
    $path = "/assignments/{$assignment->id}/submission";
    [$one, $two, $three] = [Coursework::upload($this->student), Coursework::upload($this->student), Coursework::upload($this->student)];

    $this->put($path, ['version' => 0, 'fileIds' => [$one, $two]]);
    $this->put($path, ['version' => 1, 'fileIds' => [$three, $two]])->assertSessionHasNoErrors();

    expect(AssignmentSubmissionFile::query()->orderBy('position')->pluck('file_id')->all())->toBe([$three, $two])
        ->and(File::query()->whereKey($one)->exists())->toBeFalse();
});

it('refuses files that break the rules of the assignment', function (Closure $files, string $error, array $values): void {
    $assignment = Coursework::assignment($this->course, ['max_files' => 1, 'max_file_bytes' => 2048, 'allowed_extensions' => ['pdf', 'docx']]);

    $this->put("/assignments/{$assignment->id}/submission", ['version' => 0, 'fileIds' => $files($this->student)])->assertSessionHasErrors(['fileIds' => __("assignments.files.{$error}", $values)]);
    expect(File::query()->whereNull('expires_at')->count())->toBe(0);
})->with([
    'too many' => [fn ($user): array => [Coursework::upload($user), Coursework::upload($user)], 'too_many', ['max' => '1']],
    'too big' => [
        fn ($user): array => [File::factory()->for(FileBlob::factory()->state(['size_bytes' => 2049]), 'blob')->createOne(['uploaded_by' => $user->id, 'name' => 'a.pdf'])->id],
        'too_big', ['name' => 'a.pdf', 'max' => '2 KB'],
    ],
    'another type' => [
        fn ($user): array => [File::factory()->for(FileBlob::factory()->state(['size_bytes' => 10]), 'blob')->createOne(['uploaded_by' => $user->id, 'name' => 'a.PNG'])->id],
        'wrong_type', ['name' => 'a.PNG', 'types' => 'PDF, DOCX'],
    ],
]);

it('lets a draft be too long, but not the submission', function (): void {
    $assignment = Coursework::assignment($this->course, ['accepts_text' => true, 'accepts_files' => false, 'word_limit' => 2, 'require_statement' => false]);
    $path = "/assignments/{$assignment->id}/submission";

    $this->put($path, ['version' => 0, 'text' => '<p>one two three</p>'])->assertSessionHasNoErrors();
    $this->put($path, ['version' => 1, 'text' => '<p>one two three</p>', 'submit' => true])
        ->assertSessionHasErrors(['text' => __('assignments.refused.too_long', ['words' => '3', 'over' => '1', 'limit' => '2'])]);
    $this->put($path, ['version' => 1, 'text' => '<p> </p>'])->assertSessionHasErrors('submission');
});

it('never overwrites what another device saved', function (): void {
    $assignment = Coursework::assignment($this->course);
    Coursework::submission($assignment, $this->student, ['status' => 'draft', 'submitted_at' => null, 'version' => 4]);

    $this->put("/assignments/{$assignment->id}/submission", ['version' => 3, 'fileIds' => [Coursework::upload($this->student)]])
        ->assertSessionHasErrors(['submission' => __('assignments.refused.changed_elsewhere')]);
});

it('says why nothing can be handed in', function (string $reason, Closure $prepare): void {
    $assignment = Coursework::assignment($this->course);
    $prepare($assignment, $this->student);

    $this->put("/assignments/{$assignment->id}/submission", ['version' => 0, 'fileIds' => [Coursework::upload($this->student)]])
        ->assertSessionHasErrors(['submission' => __("assignments.refused.{$reason}")]);
    expect($this->get("/assignments/{$assignment->id}")->inertiaProps('own.refusal'))->toBe(__("assignments.refused.{$reason}"));
})->with([
    'offline' => ['offline', fn ($assignment) => $assignment->update(['accepts_files' => false])],
    'locked' => ['locked', fn ($assignment, $student) => AssignmentParticipantState::factory()->createOne(['assignment_id' => $assignment->id, 'student_id' => $student->id])],
    'not open' => ['not_open', fn ($assignment) => $assignment->update(['opens_at' => now()->addMinute()])],
    'closed' => ['closed', fn ($assignment) => $assignment->update(['due_at' => now()->subDay(), 'cutoff_at' => now()->subSecond()])],
    'final grades' => ['grades_final', fn () => GradeItem::query()->update(['locked_at' => now()])],
]);

it('accepts work up to the very second of the due date and the cut-off', function (): void {
    $assignment = Coursework::assignment($this->course, ['due_at' => now(), 'cutoff_at' => now()]);

    $this->put("/assignments/{$assignment->id}/submission", ['version' => 0, 'fileIds' => [Coursework::upload($this->student)]])->assertSessionHasNoErrors();
});

it('deletes a draft with its files', function (): void {
    $assignment = Coursework::assignment($this->course, ['accepts_text' => true]);
    $path = "/assignments/{$assignment->id}/submission";
    $this->put($path, ['version' => 0, 'text' => '<p>Hi</p>', 'fileIds' => [Coursework::upload($this->student)]]);

    $this->delete($path)->assertSessionHasNoErrors()->assertRedirect("/assignments/{$assignment->id}");

    expect(AssignmentSubmission::query()->sole()->only('status', 'online_text', 'version'))->toBe(['status' => SubmissionStatus::New, 'online_text' => null, 'version' => 2])
        ->and(File::query()->count())->toBe(0);

    AssignmentParticipantState::factory()->createOne(['assignment_id' => $assignment->id, 'student_id' => $this->student->id]);
    $this->delete($path)->assertSessionHasErrors(['submission' => __('assignments.refused.locked')]);
});

it("opens a student's files only for them and their graders", function (): void {
    $assignment = Coursework::assignment($this->course);
    $file = Coursework::upload($this->student);
    $this->put("/assignments/{$assignment->id}/submission", ['version' => 0, 'fileIds' => [$file]]);
    $path = resolve(FileLibrary::class)->findMany([$file])[$file]->url;
    Storage::fake('local')->put(FileBlob::pathFor(File::query()->sole()->blob->sha256), 'text');

    $this->get($path)->assertOk();
    $this->actingAs($this->teacher)->get($path)->assertOk();
    $this->actingAs(Campus::member($this->course, CourseRole::Student))->get($path)->assertNotFound();
    $this->actingAs(Campus::member(Campus::course(), CourseRole::Teacher))->get($path)->assertNotFound();

    AssignmentSubmissionFile::query()->delete();
    $this->actingAs($this->student)->get($path)->assertNotFound();
});

it('keeps an archived course readable for its students', function (): void {
    $assignment = Coursework::assignment($this->course);
    Coursework::submission($assignment, $this->student);
    $this->course->update(['archived_at' => now()]);

    $this->get("/assignments/{$assignment->id}")->assertInertia(fn ($page) => $page->where('own.submission.status', 'submitted')->where('own.refusal', __('assignments.refused.archived')));
    $this->put("/assignments/{$assignment->id}/submission", ['version' => 1])->assertForbidden();
});

it('hides an assignment from people outside the course and items of other types', function (): void {
    $assignment = Coursework::assignment($this->course, item: ['is_visible' => false]);
    $page = ContentItem::factory()->in(Campus::section($this->course))->createOne();

    $this->get("/assignments/{$assignment->id}")->assertNotFound();
    $this->get("/assignments/{$page->id}")->assertNotFound();
    $this->actingAs($this->teacher)->get("/assignments/{$assignment->id}")->assertOk();
    $this->put("/assignments/{$assignment->id}/submission", ['version' => 0])->assertForbidden();
});
