<?php

declare(strict_types=1);

namespace Modules\Notifications\Listeners;

use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Database\Events\NoPendingMigrations;
use Illuminate\Support\Facades\Schema;
use Modules\Notifications\Actions\SyncTypes;

/**
 * An update of Kani always runs "migrate", so new types are there without a step that somebody could forget.
 */
final readonly class SyncTypesAfterMigrating
{
    public function __construct(private SyncTypes $sync) {}

    public function handle(MigrationsEnded|NoPendingMigrations $event): void
    {
        if ($event->method === 'up' && Schema::hasTable('notification_types')) {
            $this->sync->handle();
        }
    }
}
