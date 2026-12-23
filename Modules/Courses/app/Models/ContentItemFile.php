<?php

declare(strict_types=1);

namespace Modules\Courses\Models;

use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Courses\Database\Factories\ContentItemFileFactory;
use Modules\Courses\Enums\FilePurpose;
use Modules\Courses\Queries\ContentItemFileQuery;

/**
 * @property-read string $file_id
 * @property-read int $content_item_id
 * @property-read FilePurpose $purpose
 * @property-read int $position
 *
 * @method static ContentItemFileQuery query()
 */
#[UseEloquentBuilder(ContentItemFileQuery::class)]
#[UseFactory(ContentItemFileFactory::class)]
#[WithoutIncrementing]
#[WithoutTimestamps]
final class ContentItemFile extends Model
{
    /** @use HasFactory<ContentItemFileFactory> */
    use HasFactory;

    protected $primaryKey = 'file_id';

    protected $keyType = 'string';

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return ['purpose' => FilePurpose::class];
    }
}
