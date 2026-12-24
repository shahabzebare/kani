<?php

declare(strict_types=1);

namespace Modules\Assignments\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Assignments\Casts\ExtensionList;
use Modules\Assignments\Database\Factories\AssignmentFactory;
use Modules\Assignments\Enums\GradeReleaseMode;
use Modules\Assignments\Enums\NotifyGraders;
use Modules\Assignments\Queries\AssignmentQuery;

/**
 * @property-read int $id the content item's id
 * @property-read int $course_id
 * @property-read string|null $instructions cleaned HTML
 * @property-read bool $always_show_instructions
 * @property-read CarbonImmutable|null $opens_at
 * @property-read CarbonImmutable|null $due_at
 * @property-read CarbonImmutable|null $cutoff_at
 * @property-read bool $accepts_files
 * @property-read bool $accepts_text
 * @property-read int $max_files
 * @property-read int $max_file_bytes
 * @property-read list<string> $allowed_extensions empty for any type
 * @property-read int|null $word_limit
 * @property-read bool $require_submit false when every save hands the work in
 * @property-read bool $require_statement
 * @property-read bool $late_penalty_enabled
 * @property-read NotifyGraders $notify_graders
 * @property-read GradeReleaseMode $grade_release_mode
 * @property-read bool $notify_students_default
 *
 * @method static AssignmentQuery query()
 */
#[UseEloquentBuilder(AssignmentQuery::class)]
#[UseFactory(AssignmentFactory::class)]
#[WithoutIncrementing]
final class Assignment extends Model
{
    /** @use HasFactory<AssignmentFactory> */
    use HasFactory;

    /**
     * False for work done on paper or in class: there is a grade and nothing to hand in.
     */
    public function collectsWork(): bool
    {
        return $this->accepts_files || $this->accepts_text;
    }

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'opens_at' => 'immutable_datetime',
            'due_at' => 'immutable_datetime',
            'cutoff_at' => 'immutable_datetime',
            'allowed_extensions' => ExtensionList::class,
            'notify_graders' => NotifyGraders::class,
            'grade_release_mode' => GradeReleaseMode::class,
        ];
    }
}
