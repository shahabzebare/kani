<?php

declare(strict_types=1);

namespace Modules\Questions\Actions;

use Modules\Questions\Models\ImportBatch;

/**
 * Deletes imports that nobody finished, and the lists of finished ones when they can't be undone any more.
 */
final readonly class DeleteOldImports
{
    public function __construct(private DeleteImport $deleteImport) {}

    public function handle(): void
    {
        ImportBatch::query()->where('expires_at', '<', now())->eachById(function (ImportBatch $batch): void {
            $this->deleteImport->handle($batch->id);
        });
    }
}
