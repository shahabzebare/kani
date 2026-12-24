<?php

declare(strict_types=1);

namespace Modules\Assignments\Models;

use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Assignments\Database\Factories\AssignmentFeedbackFileFactory;
use Modules\Assignments\Queries\AssignmentFeedbackFileQuery;

/**
 * @property-read string $file_id
 * @property-read int $grade_id
 * @property-read int $position
 *
 * @method static AssignmentFeedbackFileQuery query()
 */
#[UseEloquentBuilder(AssignmentFeedbackFileQuery::class)]
#[UseFactory(AssignmentFeedbackFileFactory::class)]
#[WithoutIncrementing]
#[WithoutTimestamps]
final class AssignmentFeedbackFile extends Model
{
    /** @use HasFactory<AssignmentFeedbackFileFactory> */
    use HasFactory;

    protected $primaryKey = 'file_id';

    protected $keyType = 'string';
}
