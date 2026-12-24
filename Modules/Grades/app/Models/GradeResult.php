<?php

declare(strict_types=1);

namespace Modules\Grades\Models;

use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Grades\Database\Factories\GradeResultFactory;
use Modules\Grades\Enums\Audience;
use Modules\Grades\Queries\GradeResultQuery;

/**
 * A calculated total of one student: a category, or the whole course for the top one. Written only by StudentTotals.
 * PostgreSQL returns decimals as text with all their places, so they need no cast.
 *
 * @property-read int $course_id
 * @property-read int $user_id
 * @property-read int $category_id
 * @property-read Audience $audience
 * @property-read numeric-string|null $running_fraction without the columns that are still empty
 * @property-read numeric-string|null $final_fraction with empty columns as 0
 * @property-read numeric-string|null $official_percent rounded by the letter scheme, top category only
 * @property-read int|null $letter_band_id
 * @property-read bool|null $is_pass
 * @property-read int $counted_items
 * @property-read int $total_items
 * @property-read list<array{type: string, id: int, status: string, share: string|null, points: string|null}> $breakdown
 *
 * @method static GradeResultQuery query()
 */
#[UseEloquentBuilder(GradeResultQuery::class)]
#[UseFactory(GradeResultFactory::class)]
#[WithoutIncrementing]
#[WithoutTimestamps]
final class GradeResult extends Model
{
    /** @use HasFactory<GradeResultFactory> */
    use HasFactory;

    protected $primaryKey = 'course_id';

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'audience' => Audience::class,
            'is_pass' => 'boolean',
            'breakdown' => 'array',
        ];
    }
}
