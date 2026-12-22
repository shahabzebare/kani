<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Modules\Files\Actions\StoreUpload;
use Modules\Files\Contracts\FileLibrary;
use Modules\Files\Jobs\RunDeleteExpiredUploads;
use Modules\Files\Jobs\RunDeleteUnusedBlobs;
use Modules\Files\Models\File;
use Modules\Files\Models\FileBlob;
use Modules\Users\Models\User;
use Tests\Support\Uploads;

beforeEach(function (): void {
    Storage::fake('local');
    $this->user = User::factory()->create();
    $this->library = resolve(FileLibrary::class);
    $this->upload = fn (string $text): string => resolve(StoreUpload::class)
        ->handle(Uploads::make("{$text}.txt", $text), $this->user->id)->id;
});

it('keeps uploads in the order they were given', function (): void {
    $first = ($this->upload)('first');
    $second = ($this->upload)('second');

    $files = $this->library->attach([$second, $first], 'test_files', $this->user->id);

    expect(array_keys($files))->toBe([$second, $first])
        ->and($files[$first]->name)->toBe('first.txt')
        ->and(File::query()->whereNull('expires_at')->where('linked_as', 'test_files')->count())->toBe(2);
});

it('attaches only open uploads of the same person', function (Closure $prepare): void {
    $id = ($this->upload)('text');
    $userId = $prepare($id, $this->user->id, $this->library);

    expect(fn () => $this->library->attach([$id], 'test_files', $userId))->toThrow(ValidationException::class);
})->with([
    'of someone else' => [fn (string $id, int $userId): int => User::factory()->create()->id],
    'already used' => [function (string $id, int $userId, FileLibrary $library): int {
        $library->attach([$id], 'test_files', $userId);

        return $userId;
    }],
    'expired' => [function (string $id, int $userId): int {
        test()->travel(25)->hours();

        return $userId;
    }],
]);

it('accepts empty lists without a query', function (): void {
    $this->expectsDatabaseQueryCount(0);

    expect($this->library->attach([], 'test_files', 1))->toBe([])
        ->and($this->library->findMany([]))->toBe([])
        ->and($this->library->duplicate([], 1))->toBe([]);

    $this->library->delete([]);
});

it('leaves out unknown files', function (): void {
    expect($this->library->findMany(['019a0000-0000-7000-8000-000000000000']))->toBe([]);
});

it('duplicates files without copying bytes', function (): void {
    $id = ($this->upload)('text');
    $this->library->attach([$id], 'test_files', $this->user->id);

    $copies = $this->library->duplicate([$id], $this->user->id);

    expect($copies)->toHaveCount(1)
        ->and($this->library->findMany([$copies[$id]])[$copies[$id]]->name)->toBe('text.txt')
        ->and(FileBlob::query()->count())->toBe(1);
});

it('knows the largest upload', function (): void {
    expect($this->library->maxBytes())->toBe(104857600);
});

it('deletes uploads nobody saved, then their contents', function (): void {
    $kept = ($this->upload)('kept');
    ($this->upload)('forgotten');
    $this->library->attach([$kept], 'test_files', $this->user->id);

    $this->travel(25)->hours();
    dispatch(new RunDeleteExpiredUploads);
    dispatch(new RunDeleteUnusedBlobs);

    expect(File::query()->pluck('id')->all())->toBe([$kept])
        ->and(FileBlob::query()->count())->toBe(1)
        ->and(Storage::disk('local')->allFiles())->toBe([FileBlob::pathFor(hash('sha256', 'kept'))]);
});

it('keeps fresh contents for a day', function (): void {
    $this->library->delete([($this->upload)('text')]);

    dispatch(new RunDeleteUnusedBlobs);

    expect(FileBlob::query()->count())->toBe(1);
});

it('cleans up on a schedule', function (): void {
    $jobs = collect(resolve(Schedule::class)->events())->pluck('expression', 'description');

    expect($jobs[RunDeleteExpiredUploads::class])->toBe('0 * * * *')
        ->and($jobs[RunDeleteUnusedBlobs::class])->toBe('0 0 * * *');
});
