<?php

declare(strict_types=1);

namespace Modules\Assignments\Models;

use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Assignments\Database\Factories\AssignmentSubmissionFileFactory;
use Modules\Assignments\Queries\AssignmentSubmissionFileQuery;

/**
 * @property-read string $file_id
 * @property-read int $submission_id
 * @property-read int $position
 *
 * @method static AssignmentSubmissionFileQuery query()
 */
#[UseEloquentBuilder(AssignmentSubmissionFileQuery::class)]
#[UseFactory(AssignmentSubmissionFileFactory::class)]
#[WithoutIncrementing]
#[WithoutTimestamps]
final class AssignmentSubmissionFile extends Model
{
    /** @use HasFactory<AssignmentSubmissionFileFactory> */
    use HasFactory;

    protected $primaryKey = 'file_id';

    protected $keyType = 'string';
}
