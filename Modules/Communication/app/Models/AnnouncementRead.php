<?php

declare(strict_types=1);

namespace Modules\Communication\Models;

use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Modules\Communication\Queries\AnnouncementReadQuery;

/**
 * @property-read int $user_id
 * @property-read int $announcement_id
 *
 * @method static AnnouncementReadQuery query()
 */
#[UseEloquentBuilder(AnnouncementReadQuery::class)]
#[WithoutIncrementing]
#[WithoutTimestamps]
final class AnnouncementRead extends Model
{

}
