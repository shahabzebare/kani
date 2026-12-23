<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Files\Models\File;
use Modules\Files\Models\FileBlob;
use Modules\Files\Rules\SafeUpload;
use Modules\Users\Models\User;
use Tests\Support\Uploads;

beforeEach(function (): void {
    Storage::fake('local');
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

function pdf(string $name = 'notes.pdf', string $text = 'one'): UploadedFile
{
    return Uploads::make($name, "%PDF-1.4\n{$text}");
}

it('stores an upload as a temporary file', function (): void {
    $response = $this->postJson('/files', ['file' => pdf('Lecture 03.pdf')])->assertCreated();

    $file = File::query()->sole();

    expect($response->json())->toMatchArray([
        'id' => $file->id,
        'name' => 'Lecture 03.pdf',
        'sizeBytes' => 12,
        'mimeType' => 'application/pdf',
        'canPreview' => true,
        'url' => "/files/{$file->id}",
    ])
        ->and($file->uploaded_by)->toBe($this->user->id)
        ->and($file->linked_as)->toBeNull()
        ->and($file->expires_at?->equalTo(now()->addDay()))->toBeTrue();

    Storage::disk('local')->assertExists(FileBlob::pathFor(hash('sha256', "%PDF-1.4\none")));
});

it('stores the same contents once', function (): void {
    $this->postJson('/files', ['file' => pdf('a.pdf')])->assertCreated();
    $this->postJson('/files', ['file' => pdf('b.pdf')])->assertCreated();

    expect(File::query()->count())->toBe(2)
        ->and(FileBlob::query()->sole()->sha256)->toBe(hash('sha256', "%PDF-1.4\none"))
        ->and(Storage::disk('local')->allFiles())->toHaveCount(1);
});

it('refuses a file with a reason the person can act on', function (UploadedFile $file, string $message): void {
    config()->set('files.max_bytes', 2048);

    $this->withCookie('kani_locale', 'en')
        ->postJson('/files', ['file' => $file])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['file' => $message]);

    expect(File::query()->count())->toBe(0);
})->with([
    'empty' => [fn (): UploadedFile => Uploads::make('a.pdf', ''), 'This file is empty.'],
    'too big' => [fn (): UploadedFile => Uploads::make('a.zip', str_repeat('x', 3072)), 'This file is 3.0 KB. The maximum is 2 KB.'],
    'a program' => [fn (): UploadedFile => Uploads::make('setup.EXE', 'MZ'), 'Files of type exe'],
    'a page named as a PDF' => [fn (): UploadedFile => Uploads::make('a.pdf', '<html><body>x</body></html>'), "This isn't a working PDF file."],
]);

it('needs a file', function (): void {
    $this->postJson('/files', ['file' => 'text'])->assertUnprocessable()->assertJsonValidationErrors('file');
    $this->postJson('/files')->assertUnprocessable()->assertJsonValidationErrors('file');
});

it('limits how much one person uploads', function (): void {
    config()->set('files.uploads_per_ten_minutes', 1);

    $this->postJson('/files', ['file' => pdf()])->assertCreated();
    $this->postJson('/files', ['file' => pdf()])->assertTooManyRequests();
});

it('is not open to guests', function (): void {
    auth()->guard()->forgetUser();

    $this->postJson('/files', ['file' => pdf()])->assertUnauthorized();
});

it('stops when the disk is full', function (): void {
    Storage::shouldReceive('disk->putFileAs')->andReturnFalse();

    $this->withoutExceptionHandling();
    $this->postJson('/files', ['file' => pdf()]);
})->throws(RuntimeException::class, 'could not be written to the local disk');

it('leaves anything that is not an upload to the other rules', function (): void {
    $failed = false;
    new SafeUpload()->validate('file', 'text', function () use (&$failed): void {
        $failed = true;
    });

    expect($failed)->toBeFalse();
});
