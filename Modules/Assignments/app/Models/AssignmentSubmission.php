<?php

declare(strict_types=1);

namespace Modules\Assignments\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Assignments\Database\Factories\AssignmentSubmissionFactory;
use Modules\Assignments\Enums\SubmissionStatus;
use Modules\Assignments\Queries\AssignmentSubmissionQuery;

/**
 * @property-read int $id
 * @property-read int $assignment_id
 * @property-read int $student_id
 * @property-read int $attempt
 * @property-read SubmissionStatus $status
 * @property-read int|null $word_count
 * @property-read int $version goes up with every change, so that two open pages can't overwrite each other
 * @property-read CarbonImmutable|null $first_saved_at
 * @property-read CarbonImmutable|null $submitted_at
 * @property-read string|null $online_text cleaned HTML
 * @property-read CarbonImmutable $updated_at
 * @property-read int|null $files_count
 * @property-read AssignmentGrade|null $grade
 *
 * @method static AssignmentSubmissionQuery query()
 */
#[UseEloquentBuilder(AssignmentSubmissionQuery::class)]
#[UseFactory(AssignmentSubmissionFactory::class)]
final class AssignmentSubmission extends Model
{
    /** @use HasFactory<AssignmentSubmissionFactory> */
    use HasFactory;

    /**
     * @return HasOne<AssignmentGrade, $this>
     */
    public function grade(): HasOne
    {
        return $this->hasOne(AssignmentGrade::class, 'submission_id');
    }

    /**
     * @return HasMany<AssignmentSubmissionFile, $this>
     */
    public function files(): HasMany
    {
        return $this->hasMany(AssignmentSubmissionFile::class, 'submission_id')->orderBy('position');
    }

    public function isSubmitted(): bool
    {
        return $this->status === SubmissionStatus::Submitted;
    }

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'status' => SubmissionStatus::class,
            'first_saved_at' => 'immutable_datetime',
            'submitted_at' => 'immutable_datetime',
        ];
    }
}
