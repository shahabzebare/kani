<?php

declare(strict_types=1);

namespace Modules\Courses\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Courses\Database\Factories\CourseSectionFactory;
use Modules\Courses\Queries\CourseSectionQuery;

/**
 * @property-read int $id
 * @property-read int $course_id
 * @property-read int|null $position 0 is the general section. Null in the recycle bin
 * @property-read string|null $title
 * @property-read string|null $summary
 * @property-read bool $is_visible
 * @property-read CarbonImmutable|null $deleted_at
 * @property-read string|null $delete_batch_id
 * @property-read int|null $items_count
 *
 * @method static CourseSectionQuery query()
 */
#[UseEloquentBuilder(CourseSectionQuery::class)]
#[UseFactory(CourseSectionFactory::class)]
final class CourseSection extends Model
{
    /** @use HasFactory<CourseSectionFactory> */
    use HasFactory;

    /**
     * The first section, which every course keeps.
     */
    public function isGeneral(): bool
    {
        return $this->position === 0;
    }

    /**
     * @return HasMany<ContentItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ContentItem::class, 'section_id');
    }

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return ['deleted_at' => 'immutable_datetime'];
    }
}
