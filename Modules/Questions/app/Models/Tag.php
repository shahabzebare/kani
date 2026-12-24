<?php

declare(strict_types=1);

namespace Modules\Questions\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\Questions\Queries\TagQuery;

/**
 * @property-read int $id
 * @property-read int $bank_id
 * @property-read string $name as it was typed first
 * @property-read string $name_key the name without differences in spelling
 *
 * @method static TagQuery query()
 */
#[Table('question_tags')]
#[UseEloquentBuilder(TagQuery::class)]
#[WithoutTimestamps]
final class Tag extends Model
{
    /**
     * @return BelongsToMany<Question, $this>
     */
    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'question_tag_links');
    }
}
