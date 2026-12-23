<?php

declare(strict_types=1);

namespace Modules\Questions\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Questions\Enums\VersionSource;
use Modules\Questions\Enums\VersionStatus;
use Modules\Questions\Queries\VersionQuery;

/**
 * A question as it was at one time. Once it is ready or used, the database refuses to change its text and answers.
 *
 * @property-read int $id
 * @property-read int $question_id
 * @property-read int $version
 * @property-read VersionStatus $status
 * @property-read string $name
 * @property-read string $text cleaned HTML
 * @property-read string $general_feedback cleaned HTML, may be empty
 * @property-read float $default_mark
 * @property-read array<array-key, mixed> $content see the content classes in Data
 * @property-read string $search_text from AnswerText::forSearch()
 * @property-read VersionSource $source
 * @property-read int|null $created_by
 * @property-read CarbonImmutable|null $approved_at
 * @property-read CarbonImmutable|null $first_used_at
 * @property-read CarbonImmutable $created_at
 * @property-read Question $question
 *
 * @method static VersionQuery query()
 */
#[Table('question_versions')]
#[UseEloquentBuilder(VersionQuery::class)]
final class Version extends Model
{
    /**
     * @return BelongsTo<Question, $this>
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'status' => VersionStatus::class,
            'default_mark' => 'float',
            'content' => 'array',
            'source' => VersionSource::class,
            'approved_at' => 'immutable_datetime',
            'first_used_at' => 'immutable_datetime',
        ];
    }
}
