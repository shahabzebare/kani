<?php

declare(strict_types=1);

namespace Modules\Questions\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Questions\Queries\VersionFileQuery;

/**
 * An image in a version. Versions of one question, and copies of it, may share a file.
 *
 * @property-read int $question_version_id
 * @property-read string $file_id
 * @property-read Version $version
 *
 * @method static VersionFileQuery query()
 */
#[Table('question_version_files')]
#[UseEloquentBuilder(VersionFileQuery::class)]
#[WithoutIncrementing]
#[WithoutTimestamps]
final class VersionFile extends Model
{
    /**
     * @return BelongsTo<Version, $this>
     */
    public function version(): BelongsTo
    {
        return $this->belongsTo(Version::class, 'question_version_id');
    }
}
