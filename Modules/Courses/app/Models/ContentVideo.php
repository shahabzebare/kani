<?php

declare(strict_types=1);

namespace Modules\Courses\Models;

use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Courses\Database\Factories\ContentVideoFactory;
use Modules\Courses\Queries\ContentVideoQuery;

/**
 * @property-read int $id the content item's id
 * @property-read string $provider
 * @property-read string $provider_video_id
 * @property-read int $start_seconds
 * @property-read string $source_url what the teacher pasted
 *
 * @method static ContentVideoQuery query()
 */
#[UseEloquentBuilder(ContentVideoQuery::class)]
#[UseFactory(ContentVideoFactory::class)]
#[WithoutIncrementing]
#[WithoutTimestamps]
final class ContentVideo extends Model
{
    /** @use HasFactory<ContentVideoFactory> */
    use HasFactory;
}
