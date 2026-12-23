<?php

declare(strict_types=1);

namespace Modules\Courses\Models;

use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Courses\Database\Factories\ContentPageFactory;
use Modules\Courses\Queries\ContentPageQuery;

/**
 * @property-read int $id the content item's id
 * @property-read string $body cleaned HTML
 * @property-read bool $show_last_modified
 *
 * @method static ContentPageQuery query()
 */
#[UseEloquentBuilder(ContentPageQuery::class)]
#[UseFactory(ContentPageFactory::class)]
#[WithoutIncrementing]
#[WithoutTimestamps]
final class ContentPage extends Model
{
    /** @use HasFactory<ContentPageFactory> */
    use HasFactory;
}
