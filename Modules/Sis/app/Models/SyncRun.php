<?php

declare(strict_types=1);

namespace Modules\Sis\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Sis\Database\Factories\SyncRunFactory;
use Modules\Sis\Enums\HoldReason;
use Modules\Sis\Enums\SyncFailure;
use Modules\Sis\Enums\SyncStatus;
use Modules\Sis\Enums\SyncTrigger;
use Modules\Sis\Queries\SyncRunQuery;

/**
 * One sync, from the button or the clock to its end.
 *
 * @property-read int $id
 * @property-read SyncTrigger $trigger
 * @property-read int|null $triggered_by
 * @property-read SyncStatus $status
 * @property-read HoldReason|null $hold_reason
 * @property-read SyncFailure|null $error
 * @property-read array<string, array<string, int>> $counts by SyncEntity, then by SyncAction
 * @property-read int|null $approved_by
 * @property-read CarbonImmutable|null $approved_at
 * @property-read CarbonImmutable $queued_at
 * @property-read CarbonImmutable|null $started_at
 * @property-read CarbonImmutable|null $finished_at
 *
 * @method static SyncRunQuery query()
 */
#[UseEloquentBuilder(SyncRunQuery::class)]
#[UseFactory(SyncRunFactory::class)]
#[Table(name: 'sis_sync_runs')]
#[WithoutTimestamps]
final class SyncRun extends Model
{
    /** @use HasFactory<SyncRunFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'trigger' => SyncTrigger::class,
            'status' => SyncStatus::class,
            'hold_reason' => HoldReason::class,
            'error' => SyncFailure::class,
            'counts' => 'array',
            'approved_at' => 'immutable_datetime',
            'queued_at' => 'immutable_datetime',
            'started_at' => 'immutable_datetime',
            'finished_at' => 'immutable_datetime',
        ];
    }
}
