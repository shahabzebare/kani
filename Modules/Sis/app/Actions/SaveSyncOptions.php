<?php

declare(strict_types=1);

namespace Modules\Sis\Actions;

use Modules\Sis\Data\SyncOptionsData;
use Modules\Sis\Models\SisConnection;

final readonly class SaveSyncOptions
{
    public function handle(SyncOptionsData $form, int $userId): void
    {
        $connection = SisConnection::query()->firstOrFail();
        // A chosen term that the student system has dropped may stay, so that its courses keep being reported.
        $allowed = [...array_column($connection->known_terms, 'code'), ...$connection->active_term_codes];

        $connection->update([
            'active_term_codes' => array_values(array_unique(array_intersect($form->termCodes, $allowed))),
            'settings' => ['updatesTitles' => $form->updatesTitles, 'closesMissing' => $form->closesMissing],
            'updated_by' => $userId,
        ]);
    }
}
