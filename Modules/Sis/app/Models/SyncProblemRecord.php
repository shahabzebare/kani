<?php

declare(strict_types=1);

namespace Modules\Sis\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Modules\Core\Enums\SyncProblemCode;
use Modules\Sis\Enums\ProblemStatus;
use Modules\Sis\Enums\SyncEntity;
use Modules\Sis\Queries\SyncProblemQuery;

/**
 * Something the sync left for a person to decide. It closes by itself when a later sync no longer meets it.
 *
 * @property-read int $id
 * @property-read SyncProblemCode $code
 * @property-read SyncEntity $entity
 * @property-read string $external_id
 * @property-read int|null $subject_id
 * @property-read int|null $course_id
 * @property-read array<string, string> $details
 * @property-read ProblemStatus $status
 * @property-read CarbonImmutable $first_seen_at
 * @property-read CarbonImmutable $last_seen_at
 *
 * @method static SyncProblemQuery query()
 */
#[UseEloquentBuilder(SyncProblemQuery::class)]
#[Table(name: 'sis_sync_conflicts')]
#[WithoutTimestamps]
final class SyncProblemRecord extends Model
{
    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'code' => SyncProblemCode::class,
            'entity' => SyncEntity::class,
            'details' => 'array',
            'status' => ProblemStatus::class,
            'first_seen_at' => 'immutable_datetime',
            'last_seen_at' => 'immutable_datetime',
        ];
    }
}
