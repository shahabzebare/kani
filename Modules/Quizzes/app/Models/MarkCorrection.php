<?php

declare(strict_types=1);

namespace Modules\Quizzes\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Modules\Quizzes\Enums\Correction;
use Modules\Quizzes\Queries\MarkCorrectionQuery;

/**
 * How answers to one version of a question are marked in one quiz. The primary key is the quiz and the version.
 *
 * @property-read int $quiz_id
 * @property-read int $question_version_id what the student saw
 * @property-read int|null $graded_version_id
 * @property-read int $regrade_id
 * @property-read Correction $correction
 *
 * @method static MarkCorrectionQuery query()
 */
#[Table('quiz_corrections')]
#[UseEloquentBuilder(MarkCorrectionQuery::class)]
#[WithoutIncrementing]
#[WithoutTimestamps]
final class MarkCorrection extends Model
{
    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return ['correction' => Correction::class];
    }
}
