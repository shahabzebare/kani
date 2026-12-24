<?php

declare(strict_types=1);

namespace Modules\Questions\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Traits\Localizable;
use Modules\Core\Enums\Queue;
use Modules\Questions\Actions\ReadImport;
use Modules\Questions\Actions\StopImport;
use Modules\Questions\Enums\ImportFailure;

/**
 * Tried once: a file that stops the reader would do it again.
 */
#[Tries(1)]
final class RunReadImport implements ShouldQueue
{
    use Localizable;
    use Queueable;

    /**
     * @param  string  $locale  the teacher's, because some notes hold the text of a rule
     */
    public function __construct(
        private readonly int $batchId,
        private readonly string $locale,
    ) {
        $this->onQueue(Queue::Imports);
    }

    public function handle(ReadImport $action): void
    {
        $this->withLocale($this->locale, function () use ($action): void {
            $action->handle($this->batchId);
        });
    }

    public function failed(): void
    {
        resolve(StopImport::class)->handle($this->batchId, ImportFailure::Interrupted);
    }
}
