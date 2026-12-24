<?php

declare(strict_types=1);

namespace Modules\Questions\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Tries;
use Modules\Core\Enums\Queue;
use Modules\Questions\Actions\StopImport;
use Modules\Questions\Actions\WriteImport;
use Modules\Questions\Enums\ImportFailure;

#[Tries(1)]
final class RunWriteImport implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly int $batchId,
        private readonly bool $asDrafts,
        private readonly int $userId,
    ) {
        $this->onQueue(Queue::Imports);
    }

    public function handle(WriteImport $action): void
    {
        $action->handle($this->batchId, $this->asDrafts, $this->userId);
    }

    public function failed(): void
    {
        resolve(StopImport::class)->handle($this->batchId, ImportFailure::NotWritten);
    }
}
