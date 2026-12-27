<?php

declare(strict_types=1);

namespace Modules\Courses\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Courses\Database\Factories\CourseFactory;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\HiddenSections;
use Modules\Courses\Queries\CourseQuery;

/**
 * @property-read int $id
 * @property-read int $org_unit_id
 * @property-read int|null $term_id
 * @property-read string $code
 * @property-read string|null $sis_code the course's code in the student system, when it comes from there
 * @property-read string $title
 * @property-read string|null $alt_title the title in another language
 * @property-read string $search_text from CourseSearchText
 * @property-read string|null $summary
 * @property-read CarbonImmutable $starts_at
 * @property-read CarbonImmutable|null $ends_at
 * @property-read bool $is_visible
 * @property-read bool $show_week_dates
 * @property-read HiddenSections $hidden_sections
 * @property-read int|null $highlighted_section_id
 * @property-read int $structure_version grows with every change to what the course page shows
 * @property-read CarbonImmutable|null $archived_at
 * @property-read int|null $created_by
 * @property-read CarbonImmutable $created_at
 * @property-read CarbonImmutable $updated_at
 * @property-read CarbonImmutable|null $deleted_at
 * @property-read AcademicTerm|null $term
 * @property-read int|null $member_id see CourseQuery::withMembershipOf()
 * @property-read CourseRole|null $member_role
 * @property-read CarbonImmutable|null $member_last_accessed_at
 *
 * @method static CourseQuery query()
 */
#[UseEloquentBuilder(CourseQuery::class)]
#[UseFactory(CourseFactory::class)]
final class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<AcademicTerm, $this>
     */
    public function term(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'hidden_sections' => HiddenSections::class,
            'archived_at' => 'immutable_datetime',
            'deleted_at' => 'immutable_datetime',
            'member_role' => CourseRole::class,
            'member_last_accessed_at' => 'immutable_datetime',
        ];
    }
}
