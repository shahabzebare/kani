<?php

declare(strict_types=1);

namespace Modules\Sis\Actions;

use Modules\Sis\Models\SisConnection;

/**
 * Stops the sync, by night and by button, until it is resumed. A sync that is running finishes.
 */
final readonly class PauseSync
{
    public function handle(bool $paused, int $userId): void
    {
        SisConnection::query()->update(['paused' => $paused, 'updated_by' => $userId]);
    }
}
