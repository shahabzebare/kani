<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;
use Modules\Courses\Enums\CourseRole;
use Modules\Files\Actions\StoreUpload;
use Modules\Files\Models\File;
use Modules\Questions\Actions\DeleteQuestions;
use Modules\Questions\Contracts\UsesQuestions;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Enums\VersionStatus;
use Modules\Questions\Models\Question;
use Tests\Support\Campus;
use Tests\Support\Exam;
use Tests\Support\Uploads;

beforeEach(function (): void {
    Storage::fake('local');
    $this->course = Campus::course();
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->student = Campus::member($this->course, CourseRole::Student);
    $this->actingAs($this->teacher);

    $pixel = (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', true);
    $this->image = resolve(StoreUpload::class)->handle(Uploads::make('a.png', $pixel), $this->teacher->id)->id;
    $this->text = "<p><img src=\"/files/{$this->image}\" alt=\"\"></p>";
});

it('names a question without words after its type', function (): void {
    expect(Exam::question($this->course->id, QuestionKind::TrueFalse, form: ['text' => $this->text])->latest->name)->toBe(__('questions.kind.true_false'));
});

it('keeps an image as long as one version or copy shows it', function (): void {
    $question = Exam::question($this->course->id, form: ['text' => $this->text]);
    $copy = Exam::question($this->course->id, form: ['text' => $this->text, 'status' => VersionStatus::Draft]);
    $delete = resolve(DeleteQuestions::class);

    $delete->handle([$question->id], $this->teacher->id);
    expect(File::query()->find($this->image))->not->toBeNull();

    Exam::question($this->course->id, form: ['text' => 'No image'], change: $copy);
    expect(File::query()->find($this->image))->toBeNull()->and(Question::query()->count())->toBe(1);
});

it('copies the images of a question', function (): void {
    $question = Exam::question($this->course->id, form: ['text' => $this->text]);
    $this->post("/questions/{$question->id}/duplicate");
    resolve(DeleteQuestions::class)->handle([$question->id], $this->teacher->id);

    $this->get("/files/{$this->image}")->assertOk();
});

it('opens images in answers for staff, and for students who were given the question', function (): void {
    $choices = Exam::content(QuestionKind::SingleChoice)['choices'];
    $choices[1]['text'] = $this->text;
    $question = Exam::question($this->course->id, content: ['choices' => $choices]);

    $this->get("/files/{$this->image}")->assertOk();
    $this->actingAs($this->student)->get("/files/{$this->image}")->assertNotFound();

    app()->instance('test.uses', new readonly class($question->latest_version_id) implements UsesQuestions
    {
        public function __construct(private int $versionId) {}

        public function uses(array $questionIds): array
        {
            return [];
        }

        public function drawsFrom(int $categoryId): bool
        {
            return false;
        }

        public function shows(array $versionIds, int $userId): bool
        {
            return $versionIds === [$this->versionId];
        }
    });
    app()->tag('test.uses', UsesQuestions::class);

    $this->get("/files/{$this->image}")->assertOk();
});
