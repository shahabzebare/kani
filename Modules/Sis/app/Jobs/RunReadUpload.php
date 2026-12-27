<?php

declare(strict_types=1);

namespace Modules\Sis\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Tries;
use Modules\Core\Enums\Queue;
use Modules\Sis\Actions\ReadUpload;
use Modules\Sis\Actions\StopUpload;
use Modules\Sis\Enums\UploadFailure;

/**
 * Tried once: a file that stops the reader would do it again.
 */
#[Tries(1)]
final class RunReadUpload implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $uploadId)
    {
        $this->onQueue(Queue::Imports);
    }

    public function handle(ReadUpload $action): void
    {
        $action->handle($this->uploadId);
    }

    public function failed(): void
    {
        resolve(StopUpload::class)->handle($this->uploadId, UploadFailure::Interrupted);
    }
}
