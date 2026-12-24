<?php

declare(strict_types=1);

namespace Modules\Communication\Models;

use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Modules\Communication\Queries\AnnouncementFileQuery;

/**
 * @property-read string $file_id
 * @property-read int $announcement_id
 * @property-read int $position
 *
 * @method static AnnouncementFileQuery query()
 */
#[UseEloquentBuilder(AnnouncementFileQuery::class)]
#[WithoutIncrementing]
#[WithoutTimestamps]
final class AnnouncementFile extends Model
{
    protected $primaryKey = 'file_id';

    protected $keyType = 'string';
}
