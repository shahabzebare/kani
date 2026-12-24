<?php

declare(strict_types=1);

namespace Modules\Sis\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Modules\Sis\Enums\SyncEntity;
use Modules\Sis\Queries\PendingRemovalQuery;

/**
 * Access that a sync wants to take away and that waits for a person's approval.
 *
 * @property-read int $id
 * @property-read int $run_id
 * @property-read int|null $course_id
 * @property-read int $subject_id
 * @property-read SyncEntity $entity
 * @property-read string $external_id
 * @property-read string $to_status
 *
 * @method static PendingRemovalQuery query()
 */
#[UseEloquentBuilder(PendingRemovalQuery::class)]
#[Table(name: 'sis_sync_pending_removals')]
#[WithoutTimestamps]
final class PendingRemoval extends Model
{
    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return ['entity' => SyncEntity::class];
    }
}
