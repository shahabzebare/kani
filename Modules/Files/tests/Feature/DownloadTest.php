<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;
use League\Flysystem\FilesystemAdapter;
use Modules\Files\Actions\StoreUpload;
use Modules\Files\Contracts\FileLibrary;
use Modules\Files\Contracts\GrantsFileAccess;
use Modules\Files\Enums\ScanStatus;
use Modules\Files\Models\FileBlob;
use Modules\Users\Models\User;
use Tests\Support\Uploads;

beforeEach(function (): void {
    Storage::fake('local');
    $this->owner = User::factory()->create();
    $this->reader = User::factory()->create();
});

function uploadBy(User $user, string $name, string $contents): string
{
    return resolve(StoreUpload::class)->handle(Uploads::make($name, $contents), $user->id)->id;
}

function grantTo(int $userId): void
{
    app()->bind('grant', fn (): GrantsFileAccess => new readonly class($userId) implements GrantsFileAccess
    {
        public function __construct(private int $userId) {}

        public function linkedAs(): string
        {
            return 'test_files';
        }

        public function canOpen(string $fileId, int $userId): bool
        {
            return $userId === $this->userId;
        }
    });
    app()->tag('grant', GrantsFileAccess::class);
}

it('shows an upload to the person who uploaded it, and nobody else', function (): void {
    $id = uploadBy($this->owner, 'a.pdf', '%PDF-1.4');

    $this->actingAs($this->owner)->get("/files/{$id}")->assertOk();
    $this->actingAs($this->reader)->get("/files/{$id}")->assertNotFound();
});

it('asks the module that linked the file', function (): void {
    $id = uploadBy($this->owner, 'a.pdf', '%PDF-1.4');
    grantTo($this->reader->id);
    resolve(FileLibrary::class)->attach([$id], 'test_files', $this->owner->id);

    $this->actingAs($this->reader)->get("/files/{$id}")->assertOk();
    $this->actingAs($this->owner)->get("/files/{$id}")->assertNotFound();
});

it('opens nothing that no module answers for', function (): void {
    $id = uploadBy($this->owner, 'a.pdf', '%PDF-1.4');
    resolve(FileLibrary::class)->attach([$id], 'other_files', $this->owner->id);

    $this->actingAs($this->owner)->get("/files/{$id}")->assertNotFound();
});

it('never serves an infected file', function (): void {
    $id = uploadBy($this->owner, 'a.pdf', '%PDF-1.4');
    FileBlob::query()->update(['scan_status' => ScanStatus::Infected]);

    $this->actingAs($this->owner)->get("/files/{$id}")->assertNotFound();
});

it('shows safe types in the page and downloads the rest', function (string $name, string $contents, string $query, string $disposition, bool $sandboxed): void {
    $id = uploadBy($this->owner, $name, $contents);

    $response = $this->actingAs($this->owner)->get("/files/{$id}{$query}")
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->headers->get('Content-Disposition'))->toStartWith("{$disposition};")
        ->and($response->headers->has('Content-Security-Policy'))->toBe($sandboxed)
        ->and($response->headers->get('Cache-Control'))->toContain('private')->toContain('no-cache');
})->with([
    'PDF' => ['a.pdf', '%PDF-1.4', '', 'inline', false],
    'PDF to save' => ['a.pdf', '%PDF-1.4', '?download=1', 'attachment', true],
    'HTML' => ['a.html', '<!DOCTYPE html><script>alert(1)</script>', '', 'attachment', true],
    'SVG' => ['a.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>', '', 'attachment', true],
]);

it('keeps Kurdish file names', function (): void {
    $id = uploadBy($this->owner, 'وانە 3.pdf', '%PDF-1.4');

    $this->actingAs($this->owner)->get("/files/{$id}")
        ->assertHeader('Content-Disposition', 'inline; filename="____ 3.pdf"; filename*=utf-8\'\''.rawurlencode('وانە 3.pdf'));
});

it('sends the bytes once and continues a broken download', function (): void {
    $id = uploadBy($this->owner, 'a.pdf', '%PDF-1.4');
    $etag = (string) $this->actingAs($this->owner)->get("/files/{$id}")->headers->get('ETag');

    $this->get("/files/{$id}", ['If-None-Match' => $etag])->assertStatus(304);
    $this->get("/files/{$id}", ['Range' => 'bytes=0-3'])->assertStatus(206)->assertHeader('Content-Range', 'bytes 0-3/8');
});

it('redirects to a signed address on a remote disk', function (): void {
    $id = uploadBy($this->owner, 'a.pdf', '%PDF-1.4');

    Storage::shouldReceive('disk->getAdapter')->andReturn(Mockery::mock(FilesystemAdapter::class));
    Storage::shouldReceive('disk->temporaryUrl')->andReturn('https://cdn.example.com/signed');

    $this->actingAs($this->owner)->get("/files/{$id}")->assertRedirect('https://cdn.example.com/signed');
});

it('needs two queries', function (): void {
    $id = uploadBy($this->owner, 'a.pdf', '%PDF-1.4');

    // The first request also notes that the person was here.
    $this->actingAs($this->owner)->get("/files/{$id}");

    $this->expectsDatabaseQueryCount(2);
    $this->get("/files/{$id}")->assertOk();
});
