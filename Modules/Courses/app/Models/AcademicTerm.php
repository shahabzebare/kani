<?php

declare(strict_types=1);

namespace Modules\Courses\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Courses\Database\Factories\AcademicTermFactory;
use Modules\Courses\Queries\AcademicTermQuery;

/**
 * @property-read int $id
 * @property-read array<string, string> $name one entry per language
 * @property-read string|null $sis_code
 * @property-read CarbonImmutable $starts_on
 * @property-read CarbonImmutable $ends_on
 * @property-read int|null $courses_count
 *
 * @method static AcademicTermQuery query()
 */
#[UseEloquentBuilder(AcademicTermQuery::class)]
#[UseFactory(AcademicTermFactory::class)]
final class AcademicTerm extends Model
{
    /** @use HasFactory<AcademicTermFactory> */
    use HasFactory;

    /**
     * @return HasMany<Course, $this>
     */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'term_id');
    }

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return ['name' => 'array', 'starts_on' => 'immutable_date', 'ends_on' => 'immutable_date'];
    }
}
