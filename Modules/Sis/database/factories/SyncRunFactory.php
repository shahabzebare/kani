<?php

declare(strict_types=1);

namespace Modules\Sis\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Sis\Enums\SyncStatus;
use Modules\Sis\Enums\SyncTrigger;
use Modules\Sis\Models\SyncRun;

/**
 * @extends Factory<SyncRun>
 */
final class SyncRunFactory extends Factory
{
    protected $model = SyncRun::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['trigger' => SyncTrigger::Schedule, 'status' => SyncStatus::Succeeded, 'queued_at' => now(), 'started_at' => now(), 'finished_at' => now()];
    }
}
