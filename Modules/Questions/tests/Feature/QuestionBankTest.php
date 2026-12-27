<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Inertia\Testing\AssertableInertia;
use Modules\Courses\Enums\CourseRole;
use Modules\Questions\Contracts\QuestionBank;
use Modules\Questions\Contracts\UsesQuestions;
use Modules\Questions\Data\BankCategoryData;
use Modules\Questions\Data\QuestionUseData;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Enums\VersionSource;
use Modules\Questions\Enums\VersionStatus;
use Modules\Questions\Models\Bank;
use Modules\Questions\Models\Category;
use Modules\Questions\Models\Question;
use Modules\Questions\Models\Tag;
use Modules\Questions\Models\Version;
use Modules\Users\Contracts\UserDirectory;
use Tests\Support\Campus;
use Tests\Support\Exam;

beforeEach(function (): void {
    $this->course = Campus::course();
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->actingAs($this->teacher)->from('/back');
    $this->form = fn (array $change = []): array => [
        'categoryId' => Category::query()->firstOrFail()->id,
        'text' => '<p>What is the value of g?</p>',
        'content' => Exam::content(QuestionKind::SingleChoice),
        'defaultMark' => 2,
        ...$change,
    ];
});

/**
 * Something that uses these questions and draws from these categories.
 */
function usedBy(array $questionIds, array $categoryIds = []): void
{
    app()->instance('test.uses', new readonly class($questionIds, $categoryIds) implements UsesQuestions
    {
        public function __construct(private array $questionIds, private array $categoryIds) {}

        public function uses(array $questionIds): array
        {
            return array_fill_keys(array_intersect($questionIds, $this->questionIds), [new QuestionUseData('Midterm', '/quizzes/1', 3)]);
        }

        public function drawsFrom(int $categoryId): bool
        {
            return in_array($categoryId, $this->categoryIds, true);
        }

        public function shows(array $versionIds, int $userId): bool
        {
            return $versionIds !== [];
        }
    });
    app()->tag('test.uses', UsesQuestions::class);
}

it('makes a bank with one category when a teacher first opens it', function (): void {
    $this->get("/courses/{$this->course->id}/questions")->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Questions::Index')
        ->has('categories', 1)
        ->where('categories.0.questions', 0)
        ->where('questions', [])
        ->where('canChange', true));

    expect(Bank::query()->sole()->course_id)->toBe($this->course->id);
});

it('lets assistants and viewers read and only teachers change', function (CourseRole $role, int $read, int $change): void {
    $question = Exam::question($this->course->id);
    $this->actingAs(Campus::member($this->course, $role));

    $this->get("/courses/{$this->course->id}/questions")->assertStatus($read);
    $this->get("/questions/{$question->id}")->assertStatus($read);
    $this->get("/questions/{$question->id}/edit")->assertStatus($change);
    $this->get("/courses/{$this->course->id}/questions/create")->assertStatus($change);
    $this->get("/courses/{$this->course->id}/questions/pick")->assertStatus($change);
    $this->deleteJson("/courses/{$this->course->id}/questions", ['ids' => [$question->id]])->assertStatus($change === 200 ? 302 : $change);
})->with([
    [CourseRole::Teacher, 200, 200],
    [CourseRole::Assistant, 200, 403],
    [CourseRole::Viewer, 200, 403],
    [CourseRole::Student, 403, 403],
]);

it('hides the banks of other courses', function (): void {
    $other = Exam::question(Campus::course()->id);

    $this->get("/questions/{$other->id}")->assertNotFound();
    $this->get("/courses/{$other->bank->course_id}/questions")->assertNotFound();
    $this->delete("/courses/{$this->course->id}/questions", ['ids' => [$other->id]]);

    expect($other->fresh())->not->toBeNull();
});

it('shows the course tab to staff', function (): void {
    $this->get("/courses/{$this->course->id}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('course.tabs', fn ($tabs): bool => collect($tabs)->contains('key', 'questions')));
});

it('writes a question', function (): void {
    $this->get("/courses/{$this->course->id}/questions/create?kind=essay")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Questions::QuestionForm')->where('kind', 'essay')->where('question', null)->has('categories', 1));

    $this->post("/courses/{$this->course->id}/questions", ($this->form)(['kind' => 'single_choice', 'tags' => ['Hard', ' hard ', 'Chapter 1']]))
        ->assertRedirect("/courses/{$this->course->id}/questions?category=".Category::query()->sole()->id);

    $question = Question::query()->sole();

    expect($question->latest)
        ->name->toBe('What is the value of g?')
        ->version->toBe(1)
        ->status->toBe(VersionStatus::Ready)
        ->default_mark->toBe(2.0)
        ->created_by->toBe($this->teacher->id)
        ->and($question->usable_version_id)->toBe($question->latest_version_id)
        ->and($question->tags->pluck('name')->sort()->values()->all())->toBe(['Chapter 1', 'Hard']);
});

it('refuses an unknown type, an empty text and a category of another course', function (): void {
    $this->get("/courses/{$this->course->id}/questions");
    $elsewhere = Exam::question(Campus::course()->id)->category_id;

    $this->post("/courses/{$this->course->id}/questions", ($this->form)(['kind' => 'riddle']))->assertStatus(422);
    $this->post("/courses/{$this->course->id}/questions", ($this->form)(['kind' => 'essay', 'text' => '<p></p>', 'content' => ['lines' => 5]]))->assertSessionHasErrors('text');
    $this->post("/courses/{$this->course->id}/questions", ($this->form)(['kind' => 'single_choice', 'categoryId' => $elsewhere]))->assertSessionHasErrors('categoryId');

    expect(Question::query()->ofCourse($this->course->id)->count())->toBe(0);
});

it('changes an unused draft in place', function (): void {
    $question = Exam::question($this->course->id, form: ['status' => VersionStatus::Draft]);

    expect($question->usable_version_id)->toBeNull();

    $this->put("/questions/{$question->id}", ($this->form)(['text' => 'New text', 'status' => 'ready']))->assertRedirect();

    expect(Version::query()->sole())->text->toContain('New text')->version->toBe(1)
        ->and($question->refresh()->usable_version_id)->toBe($question->latest_version_id);
});

it('keeps what students were given and writes a new version', function (): void {
    $question = Exam::question($this->course->id);
    $first = $question->latest_version_id;

    $this->get("/questions/{$question->id}/edit")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Questions::QuestionForm')->where('question.version', 1)->where('question.content.choices.0.id', 'right000'));
    $this->put("/questions/{$question->id}", ($this->form)(['text' => 'New text', 'status' => 'draft']));

    $question->refresh();
    expect($question->latest->version)->toBe(2)->and($question->usable_version_id)->toBe($first);

    $this->put("/questions/{$question->id}", ($this->form)(['text' => 'New text', 'status' => 'ready']));

    $question->refresh();
    expect($question->latest->version)->toBe(2)
        ->and($question->usable_version_id)->toBe($question->latest_version_id)
        ->and(Version::query()->findOrFail($first)->text)->toContain('value of g');
});

it('makes no version when nothing changed', function (): void {
    $question = Exam::question($this->course->id);
    Exam::question($this->course->id, form: ['tags' => ['New']], change: $question);

    expect(Version::query()->count())->toBe(1)->and(Tag::query()->sole()->name)->toBe('New');
});

it('shows a question with its answers, history and uses', function (): void {
    $question = Exam::question($this->course->id);
    $first = $question->latest_version_id;
    Exam::question($this->course->id, form: ['name' => 'Second'], change: $question);
    resolve(QuestionBank::class)->markUsed([$first]);
    usedBy([$question->id]);

    $this->get("/questions/{$question->id}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Questions::Question')
        ->where('name', 'Second')
        ->has('question.options', 3)
        ->where('answerKey.correctOptions', ['right000'])
        ->has('versions', 2)
        ->where('versions.0.version', 2)
        ->where('versions.0.author', resolve(UserDirectory::class)->findMany([$this->teacher->id])[$this->teacher->id]->name)
        ->where('versions.1.isUsed', true)
        ->where('uses.0.title', 'Midterm'));
    $this->get("/questions/{$question->id}?version={$first}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('shownId', $first));
});

it('marks a try like an exam and stores nothing', function (): void {
    $question = Exam::question($this->course->id);
    $address = "/questions/{$question->id}/versions/{$question->latest_version_id}/try";

    $this->postJson($address, ['answer' => ['choice' => 'half0000']])->assertOk()->assertJson(['result' => 'partial', 'fraction' => 0.5]);
    $this->postJson($address, ['answer' => null])->assertJson(['result' => 'not_answered']);
    $this->postJson($address, ['answer' => ['choice' => 'nonsense']])->assertJsonValidationErrors('answer');
    $this->postJson("/questions/{$question->id}/versions/999/try")->assertNotFound();
});

it('never shows a student an old copy of a draft', function (): void {
    $question = Exam::question($this->course->id, form: ['status' => VersionStatus::Draft]);
    $this->get("/questions/{$question->id}");
    Exam::question($this->course->id, form: ['text' => 'Better text'], change: $question);

    $this->get("/questions/{$question->id}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('question.text', fn (string $text): bool => str_contains($text, 'Better text')));
});

it('duplicates a question', function (): void {
    $question = Exam::question($this->course->id, form: ['tags' => ['Hard'], 'name' => 'Gravity']);

    $this->post("/questions/{$question->id}/duplicate")->assertRedirect();
    $copy = Question::query()->with('latest')->whereKeyNot($question->id)->sole();

    expect($copy->latest)->name->toBe('Gravity (copy)')->source->toBe(VersionSource::Copy)->status->toBe(VersionStatus::Ready)
        ->and($copy->tags->pluck('name')->all())->toBe(['Hard']);
});

it('keeps an unapproved AI draft waiting for a teacher', function (): void {
    $question = Exam::question($this->course->id, form: ['status' => VersionStatus::Draft]);
    $question->latest->update(['source' => VersionSource::AiDraft]);

    $this->post("/questions/{$question->id}/duplicate");
    $copy = Question::query()->with('latest')->whereKeyNot($question->id)->sole();
    expect($copy->latest)->source->toBe(VersionSource::AiDraft)->status->toBe(VersionStatus::Draft);

    $this->put("/courses/{$this->course->id}/questions/status", ['ids' => [$copy->id], 'status' => 'ready'])->assertRedirect('/back');
    expect($copy->latest->refresh())->status->toBe(VersionStatus::Ready)->approved_by->toBe($this->teacher->id);

    Exam::question($this->course->id, change: $question->refresh());
    expect($question->latest->refresh())->approved_by->toBe($this->teacher->id);
});

it('finds questions by category, type, status and words', function (): void {
    $physics = Exam::question($this->course->id, form: ['name' => 'Gravity', 'tags' => ['Hard']]);
    $parent = $physics->category_id;
    $child = Exam::category($this->course->id, 'Below', $parent);
    $city = Exam::question($this->course->id, QuestionKind::ShortAnswer, form: ['name' => 'عاصمة إقليم كوردستان', 'categoryId' => $child]);
    $draft = Exam::question($this->course->id, QuestionKind::Essay, form: ['name' => 'Draft', 'status' => VersionStatus::Draft]);
    $retired = Exam::question($this->course->id, form: ['name' => 'Old']);
    $this->put("/courses/{$this->course->id}/questions/status", ['ids' => [$retired->id], 'status' => 'hidden']);

    $find = fn (string $query): array => collect($this->getJson("/courses/{$this->course->id}/questions/pick?{$query}")->assertOk()->json('rows'))->pluck('id')->sort()->values()->all();

    expect($find(''))->toBe([$physics->id, $city->id, $draft->id])
        ->and($find("category={$parent}"))->toBe([$physics->id, $city->id, $draft->id])
        ->and($find("category={$child}"))->toBe([$city->id])
        ->and($find('category=999'))->toBe([])
        ->and($find('kind=essay'))->toBe([$draft->id])
        ->and($find('status=hidden'))->toBe([$retired->id])
        ->and($find('status=draft'))->toBe([$draft->id])
        ->and($find('search='.urlencode('عاصمه')))->toBe([])
        ->and($find('search='.urlencode('کوردستان')))->toBe([$city->id])
        ->and($find('search='.urlencode('%')))->toBe([])
        ->and($find('page=2'))->toBe([]);
});

it('needs the same queries for one question and for fifty', function (int $questions): void {
    foreach (range(1, $questions) as $number) {
        Exam::question($this->course->id, form: ['name' => "Question {$number}", 'tags' => ['Hard']]);
    }

    $this->expectsDatabaseQueryCount(11);
    $this->getJson("/courses/{$this->course->id}/questions/pick")->assertOk()->assertJsonCount($questions, 'rows');
})->with([1, 12]);

it('retires questions in use and deletes the others', function (): void {
    [$used, $unused] = [Exam::question($this->course->id), Exam::question($this->course->id)];
    usedBy([$used->id]);

    $this->delete("/courses/{$this->course->id}/questions", ['ids' => [$used->id, $unused->id]])->assertRedirect('/back');

    expect(Question::query()->sole())->id->toBe($used->id)->is_hidden->toBeTrue()
        ->and(resolve(QuestionBank::class)->ready([$used->category_id]))->toBe([$used->category_id => []]);

    $this->put("/courses/{$this->course->id}/questions/status", ['ids' => [$used->id], 'status' => 'ready']);
    expect(resolve(QuestionBank::class)->ready([$used->category_id]))->toBe([$used->category_id => [$used->id => $used->latest_version_id]]);

    $this->delete("/courses/{$this->course->id}/questions", ['ids' => [Exam::question($this->course->id)->id]]);
    expect(Question::query()->count())->toBe(1);
});

it('moves questions inside the bank only', function (): void {
    $question = Exam::question($this->course->id);
    $to = Exam::category($this->course->id, 'Other');
    $elsewhere = Exam::question(Campus::course()->id)->category_id;

    $this->put("/courses/{$this->course->id}/questions/category", ['ids' => [$question->id], 'categoryId' => $elsewhere])->assertNotFound();
    $this->put("/courses/{$this->course->id}/questions/category", ['ids' => [$question->id], 'categoryId' => $to])->assertRedirect('/back');

    expect($question->refresh()->category_id)->toBe($to);
});

it('builds a tree of categories', function (): void {
    $address = "/courses/{$this->course->id}/question-categories";
    $add = function (string $name, ?int $parent = null) use ($address): int {
        $this->post($address, ['name' => $name, 'parentId' => $parent])->assertSessionHasNoErrors();

        return Category::query()->latest('id')->firstOrFail()->id;
    };
    $a = $add('A');
    $b = $add('B', $a);
    $c = $add('C', $b);
    $d = $add('D');

    $this->post($address, ['name' => ' b ', 'parentId' => $a])->assertSessionHasErrors('name');
    $this->post($address, ['name' => 'X', 'parentId' => 999])->assertSessionHasErrors('parentId');
    $this->put("/question-categories/{$a}", ['name' => 'A', 'parentId' => $c])->assertSessionHasErrors('parentId');
    $this->put("/question-categories/{$b}", ['name' => 'B2', 'parentId' => $d])->assertSessionHasNoErrors();
    $this->put("/question-categories/{$d}", ['name' => 'D', 'parentId' => $a])->assertSessionHasNoErrors();

    expect(Category::query()->findOrFail($c)->depth)->toBe(4)
        ->and(array_map(fn (BankCategoryData $category): string => "{$category->depth} {$category->name}", array_slice(resolve(QuestionBank::class)->categories($this->course->id), 1)))
        ->toBe(['1 A', '2 D', '3 B2', '4 C']);

    $five = $add('5', $c);
    $six = $add('6', $five);
    $this->post($address, ['name' => '7', 'parentId' => $six])->assertSessionHasErrors('parentId');
});

it('deletes a category without losing a question', function (): void {
    $question = Exam::question($this->course->id);
    $home = $question->category_id;
    $delete = fn (int $id, ?int $moveTo = null) => $this->delete("/question-categories/{$id}", ['moveTo' => $moveTo]);

    $delete($home)->assertSessionHasErrors('category');
    $other = Exam::category($this->course->id, 'Other');
    $child = Exam::category($this->course->id, 'Below', $home);
    $delete($home)->assertSessionHasErrors('category');
    $delete($child)->assertSessionHasNoErrors();
    $delete($home)->assertSessionHasErrors('category');
    $delete($home, 999)->assertSessionHasErrors('category');
    usedBy([], [$home]);
    $delete($home, $other)->assertSessionHasErrors('category');
    usedBy([]);
    $delete($home, $other)->assertSessionHasNoErrors();

    expect($question->refresh()->category_id)->toBe($other)->and(Category::query()->count())->toBe(1);
});

it('hands a quiz what it needs', function (): void {
    $bank = resolve(QuestionBank::class);
    $ready = Exam::question($this->course->id, form: ['name' => 'Ready', 'defaultMark' => 3]);
    $draft = Exam::question($this->course->id, form: ['name' => 'Draft', 'status' => VersionStatus::Draft]);
    $foreign = Exam::question(Campus::course()->id);
    $found = $bank->questions($this->course->id, [$ready->id, $draft->id, $foreign->id]);

    expect(array_keys($found))->toEqualCanonicalizing([$ready->id, $draft->id])
        ->and($found[$ready->id])->versionId->toBe($ready->latest_version_id)->defaultMark->toBe(3.0)
        ->and($found[$draft->id]->versionId)->toBeNull()
        ->and($bank->currentVersions([$ready->id, $draft->id]))->toBe([$ready->id => $ready->latest_version_id]);
});

it('tells a quiz how a question went on', function (): void {
    $bank = resolve(QuestionBank::class);
    $first = Exam::question($this->course->id, form: ['name' => 'First']);
    $old = $first->latest_version_id;
    $bank->markUsed([$old]);
    $new = Exam::question($this->course->id, content: ['shuffle' => true], form: ['name' => 'Second'], change: $first)->latest_version_id;

    $history = $bank->histories([$old, $new])[$first->id];

    expect($history)->id->toBe($first->id)->name->toBe('Second')->versions->toEqual([$old => 1, $new => 2])->currentVersionId->toBe($new)
        ->and($bank->histories([]))->toBe([]);
    $this->get($history->editUrl)->assertOk();
});

it('refuses to change a used version, even straight in the database', function (): void {
    Exam::question($this->course->id)->latest->update(['text' => 'Other']);
})->throws(QueryException::class);
