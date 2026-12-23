<?php

declare(strict_types=1);

namespace Modules\Courses\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Courses\Database\Factories\ContentItemFactory;
use Modules\Courses\Queries\ContentItemQuery;

/**
 * @property-read int $id
 * @property-read int $course_id
 * @property-read int $section_id
 * @property-read int|null $position null in the recycle bin
 * @property-read string $type a key of ActivityType
 * @property-read string $title
 * @property-read string|null $description
 * @property-read bool $show_description
 * @property-read bool $is_visible
 * @property-read CarbonImmutable $updated_at
 * @property-read CarbonImmutable $content_updated_at
 * @property-read CarbonImmutable|null $deleted_at
 * @property-read string|null $delete_batch_id
 * @property-read CourseSection $section
 *
 * @method static ContentItemQuery query()
 */
#[UseEloquentBuilder(ContentItemQuery::class)]
#[UseFactory(ContentItemFactory::class)]
final class ContentItem extends Model
{
    /** @use HasFactory<ContentItemFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<CourseSection, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(CourseSection::class);
    }

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return ['content_updated_at' => 'immutable_datetime', 'deleted_at' => 'immutable_datetime'];
    }
}
