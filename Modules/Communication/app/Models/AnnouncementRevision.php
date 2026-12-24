<?php

declare(strict_types=1);

namespace Modules\Communication\Models;

use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Modules\Communication\Queries\AnnouncementRevisionQuery;

/**
 * @property-read int $id
 * @property-read int $announcement_id
 * @property-read string $title
 * @property-read string $body_html
 * @property-read int|null $edited_by
 *
 * @method static AnnouncementRevisionQuery query()
 */
#[UseEloquentBuilder(AnnouncementRevisionQuery::class)]
#[WithoutTimestamps]
final class AnnouncementRevision extends Model
{

}
