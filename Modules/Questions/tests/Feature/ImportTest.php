<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Modules\Courses\Enums\CourseRole;
use Modules\Files\Models\File;
use Modules\Questions\Actions\DeleteImport;
use Modules\Questions\Actions\ReadImport;
use Modules\Questions\Actions\StopImport;
use Modules\Questions\Actions\UndoImport;
use Modules\Questions\Actions\WriteImport;
use Modules\Questions\Contracts\UsesQuestions;
use Modules\Questions\Data\QuestionUseData;
use Modules\Questions\Enums\ImportFailure;
use Modules\Questions\Enums\ImportItemStatus;
use Modules\Questions\Enums\ImportStatus;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Enums\TextEncoding;
use Modules\Questions\Enums\VersionSource;
use Modules\Questions\Enums\VersionStatus;
use Modules\Questions\Jobs\RunDeleteOldImports;
use Modules\Questions\Jobs\RunReadImport;
use Modules\Questions\Jobs\RunWriteImport;
use Modules\Questions\Models\Category;
use Modules\Questions\Models\ImportBatch;
use Modules\Questions\Models\ImportCategory;
use Modules\Questions\Models\ImportFile;
use Modules\Questions\Models\ImportItem;
use Modules\Questions\Models\Question;
use Modules\Questions\Models\Tag;
use Modules\Questions\Models\Version;
use Modules\Questions\Services\BankVisits;
use Modules\Questions\Services\CategoryTree;
use Tests\Support\Campus;
use Tests\Support\Exam;
use Tests\Support\MoodleFile;
use Tests\Support\Uploads;

beforeEach(function (): void {
    Storage::fake('local');
    $this->course = Campus::course();
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->actingAs($this->teacher)->from('/back');
});

/**
 * Two essays and a question that Kani doesn't have.
 */
function mixed(): string
{
    return MoodleFile::xml(MoodleFile::essay('One', 'One?'), MoodleFile::question('matching', name: 'Capitals'), MoodleFile::essay('Two', 'Two?'));
}

/**
 * @param  list<int>  $questionIds
 */
function inQuiz(array $questionIds): void
{
    app()->instance('test.import.uses', new readonly class($questionIds) implements UsesQuestions
    {
        /**
         * @param  list<int>  $questionIds
         */
        public function __construct(private array $questionIds) {}

        public function uses(array $questionIds): array
        {
            return array_fill_keys(array_intersect($questionIds, $this->questionIds), [new QuestionUseData('Midterm', '/quizzes/1', 0)]);
        }

        public function drawsFrom(int $categoryId): bool
        {
            return false;
        }

        public function shows(array $versionIds, int $userId): bool
        {
            return false;
        }
    });
    app()->tag('test.import.uses', UsesQuestions::class);
}

it('brings a file into the bank, from the upload to the result', function (): void {
    $this->get("/courses/{$this->course->id}/questions/import")->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Questions::Import')->has('categories', 1)->where('maxBytes', 50 * 1024 * 1024)->where('recent', []));

    $fileId = $this->postJson('/files', ['file' => Uploads::make('bank.xml', mixed())])->assertSuccessful()->json('id');
    $this->post("/courses/{$this->course->id}/question-imports", ['fileId' => $fileId, 'categoryId' => Category::query()->sole()->id])
        ->assertRedirect('/question-imports/'.ImportBatch::query()->sole()->id);
    $address = '/question-imports/'.ImportBatch::query()->sole()->id;

    $this->get($address)->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Questions::ImportPreview')
        ->where('import.status', 'preview_ready')
        ->where('import.fileName', 'bank.xml')
        ->where('import.counts', ['ok' => 2, 'unsupported' => 1])
        ->where('unsupported', ['matching' => 1])
        ->where('wanted', 2)
        ->has('items', 3)
        ->where('items.0.name', 'One')
        ->where('items.0.question.text', 'One?')
        ->where('items.0.answerKey.kind', 'essay')
        ->where('items.1.kind', null)
        ->where('items.1.sourceType', 'matching')
        ->where('items.1.notes.0.code', 'unsupported')
        ->where('items.1.question', null));
    $this->get("{$address}?status=unsupported")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->has('items', 1)->where('pages.total', 1));

    expect(Question::query()->count())->toBe(0);

    $this->post("{$address}/confirm")->assertRedirect($address);
    $this->post("{$address}/confirm")->assertRedirect($address);

    $question = Question::query()->with('latest')->orderBy('id')->firstOrFail();
    expect(Question::query()->count())->toBe(2)
        ->and($question->usable_version_id)->toBe($question->latest_version_id)
        ->and($question->latest->only(['version', 'status', 'name', 'text', 'source', 'created_by']))->toBe([
            'version' => 1, 'status' => VersionStatus::Ready, 'name' => 'One', 'text' => 'One?', 'source' => VersionSource::Import, 'created_by' => $this->teacher->id,
        ]);
    $this->get($address)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('import.status', 'completed')
        ->where('import.counts', ['imported' => 2, 'unsupported' => 1])
        ->where('items.0.questionId', $question->id));
    $this->get("/questions/{$question->id}")->assertOk();
    $this->get("/courses/{$this->course->id}/questions/import")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->has('recent', 1));
});

it('needs few queries, however many questions there are', function (): void {
    $batch = MoodleFile::import($this->course, MoodleFile::xml(...array_map(fn (int $number): string => MoodleFile::category("top/C{$number}").MoodleFile::essay("Q{$number}", "Q{$number}?"), range(1, 30))));

    $this->expectsDatabaseQueryCount(16);
    $this->get("/question-imports/{$batch->id}")->assertOk();
});

it('is for teachers of the course only', function (CourseRole $role): void {
    $batch = MoodleFile::import($this->course, mixed());
    $this->actingAs(Campus::member($this->course, $role));

    $this->get("/courses/{$this->course->id}/questions/import")->assertForbidden();
    $this->postJson("/courses/{$this->course->id}/question-imports", ['fileId' => fake()->uuid(), 'categoryId' => 1])->assertForbidden();
    $this->get("/question-imports/{$batch->id}")->assertForbidden();
    $this->get("/question-imports/{$batch->id}/report")->assertForbidden();
    $this->post("/question-imports/{$batch->id}/confirm")->assertForbidden();
    $this->post("/question-imports/{$batch->id}/undo")->assertForbidden();
    $this->put("/question-imports/{$batch->id}/items", ['isWanted' => false])->assertForbidden();
    $this->put("/question-imports/{$batch->id}/encoding", ['encoding' => 'UTF-8'])->assertForbidden();
    $this->put("/question-imports/{$batch->id}/categories/1")->assertForbidden();
    $this->delete("/question-imports/{$batch->id}")->assertForbidden();
})->with([[CourseRole::Assistant], [CourseRole::Student]]);

it('hides an import from teachers of other courses', function (): void {
    $batch = MoodleFile::import($this->course, mixed());
    $this->actingAs(Campus::member(Campus::course(), CourseRole::Teacher));

    $status = $this->get("/question-imports/{$batch->id}")->status();
    expect($status)->toBeIn([403, 404]);
});

it('never lets anyone download the uploaded file again', function (): void {
    Queue::fake();
    $batch = MoodleFile::import($this->course, mixed());

    $this->get("/files/{$batch->file_id}")->assertNotFound();
});

it('refuses a category of another bank, a file that is gone and one that is too large', function (): void {
    $file = fn (): string => $this->postJson('/files', ['file' => Uploads::make('bank.xml', mixed())])->json('id');
    $this->get("/courses/{$this->course->id}/questions/import");
    $categoryId = Category::query()->sole()->id;
    $address = "/courses/{$this->course->id}/question-imports";

    $this->post($address, ['fileId' => $file(), 'categoryId' => Exam::category(Campus::course()->id, 'Other')])->assertSessionHasErrors('categoryId');
    $this->post($address, ['fileId' => fake()->uuid(), 'categoryId' => $categoryId])->assertInvalid();
    $big = $file();
    DB::table('file_blobs')->update(['size_bytes' => 51 * 1024 * 1024]);
    $this->post($address, ['fileId' => $big, 'categoryId' => $categoryId])->assertSessionHasErrors(['fileId' => __('questions.import.failure.too_big', ['detail' => '50 MB'])]);

    expect(ImportBatch::query()->count())->toBe(0);
});

it('asks which letters look right when the file does not say', function (): void {
    $batch = MoodleFile::import($this->course, (string) UConverter::transcode('ما هي عاصمة العراق؟{=بغداد}', TextEncoding::ArabicWindows->converter(), 'UTF-8'), 'old.txt');

    expect($batch->status)->toBe(ImportStatus::AwaitingEncoding)->and($batch->samples[0]['lines'])->toBe(['ما هي عاصمة العراق؟{=بغداد}']);

    $this->put("/question-imports/{$batch->id}/encoding", ['encoding' => 'nonsense'])->assertStatus(422);
    $this->put("/question-imports/{$batch->id}/encoding", ['encoding' => TextEncoding::ArabicWindows->value])->assertRedirect('/back');
    $this->put("/question-imports/{$batch->id}/encoding", ['encoding' => TextEncoding::ArabicIso->value])->assertRedirect('/back');

    expect($batch->refresh()->status)->toBe(ImportStatus::PreviewReady)
        ->and($batch->encoding)->toBe(TextEncoding::ArabicWindows)
        ->and(ImportItem::query()->sole()->payload['text'])->toContain('ما هي عاصمة العراق؟');
});

it('leaves out what the teacher does not want', function (): void {
    $batch = MoodleFile::import($this->course, mixed());
    $items = ImportItem::query()->orderBy('position')->get();
    $address = "/question-imports/{$batch->id}";

    $this->put("{$address}/items", ['isWanted' => false, 'status' => 'ok']);
    expect(ImportItem::query()->wanted()->count())->toBe(0);
    $this->post("{$address}/confirm")->assertSessionHasErrors(['import' => __('questions.import.nothing_chosen')]);

    $this->put("{$address}/items", ['isWanted' => true, 'ids' => [$items[1]->id, $items[2]->id]]);
    expect(ImportItem::query()->wanted()->pluck('name')->all())->toBe(['Two']);
    $this->post("{$address}/confirm", ['asDrafts' => true]);

    expect(Version::query()->sole()->status)->toBe(VersionStatus::Draft)
        ->and(Question::query()->sole()->usable_version_id)->toBeNull()
        ->and($batch->refresh()->counts)->toEqual(['imported' => 1, 'skipped' => 1, 'unsupported' => 1]);

    $this->put("{$address}/items", ['isWanted' => true, 'status' => 'skipped'])->assertRedirect('/back');
    expect($items[0]->refresh()->is_wanted)->toBeFalse();
});

it('leaves out questions that the bank already has', function (): void {
    $image = '<p><img src="@@PLUGINFILE@@/a.png" alt=""></p>';
    $file = MoodleFile::xml(
        MoodleFile::essay('One', $image, '').'',
        MoodleFile::question('multichoice', MoodleFile::answer('A', 100).MoodleFile::answer('B', 0), $image, files: '<file name="a.png" path="/" encoding="base64">'.MoodleFile::PNG.'</file>'),
        MoodleFile::essay('Two', 'Two?'),
        MoodleFile::essay('Two again', '<p>Two?</p>'),
    );
    $first = MoodleFile::import($this->course, $file);
    expect(array_column(ImportItem::query()->orderBy('position')->get()->last()->notes, 'params'))->toBe([['number' => '3']]);
    MoodleFile::confirm($first);

    $second = MoodleFile::import($this->course, $file);
    $items = ImportItem::query()->ofBatch($second->id)->orderBy('position')->get();
    expect($items[1]->status)->toBe(ImportItemStatus::Duplicate)
        ->and($items[1]->is_wanted)->toBeFalse()
        ->and($items[1]->duplicate_of_question_id)->toBe(Question::query()->where('type', 'single_choice')->sole()->id)
        ->and($items[2]->status)->toBe(ImportItemStatus::Duplicate);
});

it('does not take an ID number that is used', function (): void {
    $file = MoodleFile::xml(
        MoodleFile::essay('One', 'One?', '<idnumber>A1</idnumber>'),
        MoodleFile::essay('Two', 'Two?', '<idnumber>A1</idnumber>'),
        MoodleFile::essay('Three', 'Three?', '<idnumber>'.str_repeat('x', 101).'</idnumber>'),
        MoodleFile::essay('Four', 'Four?', '<idnumber>B2</idnumber>'),
    );
    $batch = MoodleFile::import($this->course, $file);
    expect(ImportItem::query()->orderBy('position')->pluck('status')->all())->toEqual([ImportItemStatus::Ok, ImportItemStatus::Warning, ImportItemStatus::Warning, ImportItemStatus::Ok]);

    // Somebody else takes a number while this teacher looks at the preview.
    $other = Exam::question($this->course->id);
    DB::table('questions')->where('id', $other->id)->update(['idnumber' => 'B2']);
    MoodleFile::confirm($batch);

    expect(Question::query()->whereKeyNot($other->id)->orderBy('id')->pluck('idnumber')->all())->toBe(['A1', null, null, null]);
});

it('sends the questions of a category to another one', function (): void {
    $lab = Exam::category($this->course->id, 'Lab');
    $batch = MoodleFile::import($this->course, MoodleFile::xml(
        MoodleFile::category('top/Mechanics/Force'), MoodleFile::essay('One', 'One?'),
        MoodleFile::category('top/Lab/Tools'), MoodleFile::essay('Two', 'Two?'),
        MoodleFile::category('top/Heat'), MoodleFile::essay('Three', 'Three?'),
        MoodleFile::category('top/Heat/Engines'), MoodleFile::essay('Four', 'Four?'),
    ));
    $planned = ImportCategory::query()->get()->keyBy('name');
    $address = "/question-imports/{$batch->id}";

    $this->get($address)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('fileCategories', fn ($found): bool => collect($found)->map(fn ($category): array => [$category['name'], $category['depth'], $category['questions']])->all() === [
            ['Mechanics', 1, 0], ['Force', 2, 1], ['Lab', 1, 0], ['Tools', 2, 1], ['Heat', 1, 1], ['Engines', 2, 1],
        ])
        ->where('items.0.category', 'Force'));

    $this->put("{$address}/categories/{$planned['Force']->id}", ['categoryId' => $lab])->assertRedirect('/back');
    $this->put("{$address}/categories/{$planned['Heat']->id}", ['categoryId' => $lab]);
    $this->put("{$address}/categories/{$planned['Heat']->id}", ['categoryId' => null]);
    $this->put("{$address}/categories/{$planned['Tools']->id}", ['categoryId' => Exam::category(Campus::course()->id, 'Other')])->assertSessionHasErrors('categoryId');
    MoodleFile::confirm($batch);
    $this->put("{$address}/categories/{$planned['Heat']->id}", ['categoryId' => $lab])->assertRedirect('/back');

    expect($planned['Heat']->refresh()->existing_category_id)->toBeNull()
        ->and(Category::query()->where('name', 'Mechanics')->exists())->toBeFalse()
        ->and(Question::query()->with('latest')->get()->mapWithKeys(fn (Question $question): array => [$question->latest->name => Category::query()->findOrFail($question->category_id)->name])->all())
        ->toBe(['One' => 'Lab', 'Two' => 'Tools', 'Three' => 'Heat', 'Four' => 'Engines']);
});

it('puts everything into the chosen category when the teacher wants that', function (): void {
    MoodleFile::confirm(MoodleFile::import($this->course, MoodleFile::xml(MoodleFile::category('top/Mechanics'), MoodleFile::essay()), useCategories: false));

    expect(Category::query()->count())->toBe(1)->and(Question::query()->count())->toBe(1);
});

it('keeps categories within the deepest level', function (): void {
    $names = implode('/', array_map(fn (int $number): string => "L{$number}", range(1, 12)));
    $batch = MoodleFile::import($this->course, MoodleFile::xml(MoodleFile::category("top/{$names}"), MoodleFile::essay('One', 'One?'), MoodleFile::category('top/X/Y'), MoodleFile::essay('Two', 'Two?')));
    expect(ImportItem::query()->orderBy('position')->firstOrFail()->notes)->toEqual([['code' => 'category_too_deep', 'params' => ['name' => 'L12']]]);

    // The teacher sends a category to the deepest one there is, so the one inside it has no room.
    $deepest = Category::query()->sole()->id;
    foreach (range(2, CategoryTree::DEEPEST) as $level) {
        $deepest = Exam::category($this->course->id, "Deep {$level}", $deepest);
    }
    $this->put("/question-imports/{$batch->id}/categories/".ImportCategory::query()->where('name', 'X')->sole()->id, ['categoryId' => $deepest]);
    MoodleFile::confirm($batch);

    expect(Question::query()->orderByDesc('id')->firstOrFail()->category_id)->toBe($deepest);
});

it('adds the tags of all questions', function (): void {
    $tags = fn (string ...$names): string => '<tags>'.implode('', array_map(fn (string $name): string => "<tag><text>{$name}</text></tag>", $names)).'</tags>';
    MoodleFile::confirm(MoodleFile::import($this->course, MoodleFile::xml(MoodleFile::essay('One', 'One?', $tags('Physics', '2026')), MoodleFile::essay('Two', 'Two?', $tags('physics')))));

    expect(Tag::query()->withCount('questions')->orderBy('name')->get()->map(fn (Tag $tag): array => [$tag->name, $tag->questions_count])->all())->toBe([['2026', 1], ['Physics', 2]]);
});

it('shows images of the preview to staff and keeps only those that a question shows', function (): void {
    $file = '<file name="a.png" path="/" encoding="base64">'.MoodleFile::PNG.'</file>';
    $batch = MoodleFile::import($this->course, MoodleFile::xml(MoodleFile::question('essay', text: '<p><img src="@@PLUGINFILE@@/a.png" alt=""></p>', files: $file), MoodleFile::essay()));
    $image = ImportFile::query()->sole()->file_id;

    $this->get("/files/{$image}")->assertOk();
    $this->actingAs(Campus::member($this->course, CourseRole::Student))->get("/files/{$image}")->assertNotFound();
    $this->actingAs($this->teacher);

    $second = MoodleFile::import($this->course, MoodleFile::xml(MoodleFile::question('essay', text: '<p>Other <img src="@@PLUGINFILE@@/a.png" alt=""></p>', files: $file)));
    MoodleFile::confirm($batch);
    $this->delete("/question-imports/{$second->id}")->assertRedirect("/courses/{$this->course->id}/questions/import");

    expect(File::query()->pluck('id')->all())->toBe([$image])->and(ImportFile::query()->count())->toBe(0);
    $this->get("/files/{$image}")->assertOk();
});

it('undoes an import, but keeps questions that are used or changed', function (): void {
    $batch = MoodleFile::confirm(MoodleFile::import($this->course, MoodleFile::xml(
        MoodleFile::category('top/A/B'), MoodleFile::essay('Used', 'Used?'), str_replace('<hidden>0', '<hidden>1', MoodleFile::essay('Changed', 'Changed?')),
        MoodleFile::category('top/C/D'), MoodleFile::essay('Same', 'Same?'),
    )));
    $questions = Question::query()->with('latest')->get()->keyBy(fn (Question $question): string => $question->latest->name);
    inQuiz([$questions['Used']->id]);
    Exam::question($this->course->id, QuestionKind::Essay, form: ['text' => 'New?', 'status' => VersionStatus::Draft], change: $questions['Changed']);

    $this->post("/question-imports/{$batch->id}/undo")->assertRedirect("/question-imports/{$batch->id}");
    $this->post("/question-imports/{$batch->id}/undo")->assertRedirect("/question-imports/{$batch->id}");

    expect(Question::query()->orderBy('id')->pluck('id')->all())->toBe([$questions['Used']->id, $questions['Changed']->id])
        ->and($batch->refresh()->status)->toBe(ImportStatus::Undone)
        ->and($batch->counts)->toMatchArray(['imported' => 3, 'undone' => 1, 'kept' => 2])
        ->and(Category::query()->orderBy('id')->pluck('name')->slice(1)->values()->all())->toBe(['A', 'B']);
});

it('gives the list of all questions as a table that can not run formulas', function (): void {
    $batch = MoodleFile::import($this->course, MoodleFile::xml(MoodleFile::essay('=HYPERLINK("http://x")', 'One?'), MoodleFile::question('matching', name: 'عاصمة'), MoodleFile::question('coderunner')));
    $csv = $this->get("/question-imports/{$batch->id}/report")->assertOk()->assertDownload("import-{$batch->id}.csv")->streamedContent();

    expect($csv)->toStartWith("\u{FEFF}")->toContain('"\'=HYPERLINK(""http://x"")"')->toContain('عاصمة')->toContain(__('questions.import.type.matching'))->toContain('coderunner')
        ->toContain(__('questions.import.note.unsupported'))->toContain(__('questions.import.status.unsupported'))->toContain(__('question.kind.essay'));
});

it('writes all questions or none', function (): void {
    $batch = MoodleFile::import($this->course, mixed());
    Queue::fake();
    MoodleFile::confirm($batch);
    expect($batch->status)->toBe(ImportStatus::Committing);
    // A date of the bank that no longer fits stops the write in the middle.
    DB::table('question_import_items')->where('name', 'Two')->update(['payload' => DB::raw("jsonb_set(payload, '{default_mark}', '-5')")]);

    $job = new RunWriteImport($batch->id, false, $this->teacher->id);
    expect(fn () => $job->handle(resolve(WriteImport::class)))->toThrow(QueryException::class);
    $job->failed();
    $job->failed();

    expect(Question::query()->count())->toBe(0)
        ->and($batch->refresh()->status)->toBe(ImportStatus::PreviewReady)
        ->and($batch->failure_code)->toBe(ImportFailure::NotWritten)
        ->and(ImportItem::query()->count())->toBe(3);
});

it('skips a question whose contents are gone', function (): void {
    $batch = MoodleFile::import($this->course, mixed());
    DB::table('question_import_items')->where('name', 'Two')->update(['payload' => null]);
    MoodleFile::confirm($batch);

    expect(Question::query()->count())->toBe(1)->and(ImportItem::query()->where('name', 'Two')->sole()->status)->toBe(ImportItemStatus::Skipped);
});

it('throws a file away when the server fails to read it', function (): void {
    Queue::fake();
    $batch = MoodleFile::import($this->course, mixed());
    Queue::assertPushedOn('imports', RunReadImport::class);
    $fileId = $batch->file_id;
    new RunReadImport($batch->id, 'ckb')->failed();

    expect($batch->refresh()->status)->toBe(ImportStatus::Failed)
        ->and($batch->failure_code)->toBe(ImportFailure::Interrupted)
        ->and(File::query()->find($fileId))->toBeNull();
});

it('does nothing at the wrong step', function (): void {
    $batch = MoodleFile::import($this->course, mixed());
    resolve(ReadImport::class)->handle($batch->id);
    resolve(WriteImport::class)->handle($batch->id, false, $this->teacher->id);
    resolve(UndoImport::class)->handle($batch->id, $this->teacher->id);
    resolve(StopImport::class)->handle($batch->id, ImportFailure::Interrupted);
    expect($batch->refresh()->status)->toBe(ImportStatus::PreviewReady)->and(ImportItem::query()->count())->toBe(3);

    $batch->update(['status' => ImportStatus::Committing]);
    resolve(DeleteImport::class)->handle($batch->id);
    expect(ImportBatch::query()->count())->toBe(1);
});

it('forgets imports after a while and keeps their questions', function (): void {
    $done = MoodleFile::confirm(MoodleFile::import($this->course, mixed()));
    $open = MoodleFile::import($this->course, MoodleFile::xml(MoodleFile::essay('Three', 'Three?')));

    CarbonImmutable::setTestNow(now()->addDays(8));
    dispatch(new RunDeleteOldImports);
    expect(ImportBatch::query()->pluck('id')->all())->toBe([$done->id])->and($open->exists)->toBeTrue();

    CarbonImmutable::setTestNow(now()->addDays(23));
    dispatch(new RunDeleteOldImports);
    expect(ImportBatch::query()->count())->toBe(0)->and(Question::query()->count())->toBe(2);
});

it('makes no import for a course without the right to change its bank', function (): void {
    expect(fn () => resolve(BankVisits::class)->import(0))->toThrow(ModelNotFoundException::class);
});
