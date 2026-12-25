<?php

declare(strict_types=1);

namespace Modules\Sis\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Tries;
use Modules\Core\Enums\Queue;
use Modules\Sis\Actions\SaveUpload;
use Modules\Sis\Actions\StopUpload;
use Modules\Sis\Enums\UploadFailure;

#[Tries(1)]
final class RunSaveUpload implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $uploadId,
        public readonly bool $updates,
    ) {
        $this->onQueue(Queue::Imports);
    }

    public function handle(SaveUpload $action): void
    {
        $action->handle($this->uploadId, $this->updates);
    }

    public function failed(): void
    {
        resolve(StopUpload::class)->handle($this->uploadId, UploadFailure::NotFinished);
    }
}
