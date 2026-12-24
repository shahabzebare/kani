<?php

declare(strict_types=1);

namespace Modules\Sis\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Modules\Sis\Queries\SyncChangeQuery;

/**
 * A line in the log of what the sync changed. Read it with SyncChangeLog.
 *
 * @property-read int $id
 *
 * @method static SyncChangeQuery query()
 */
#[UseEloquentBuilder(SyncChangeQuery::class)]
#[Table(name: 'sis_sync_changes')]
#[WithoutTimestamps]
final class SyncChangeRecord extends Model {}
