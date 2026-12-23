<?php

declare(strict_types=1);

namespace Modules\Questions\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Queries\QuestionQuery;

/**
 * What stays the same when a question changes. Its text and answers are in its versions.
 *
 * @property-read int $id
 * @property-read int $bank_id
 * @property-read int $category_id
 * @property-read int|null $latest_version_id
 * @property-read int|null $usable_version_id the newest version that is not a draft
 * @property-read QuestionKind $type
 * @property-read bool $is_hidden
 * @property-read int|null $created_by
 * @property-read CarbonImmutable $updated_at
 * @property-read Bank $bank
 * @property-read Version $latest
 * @property-read Version|null $usable
 * @property-read Collection<int, Tag> $tags
 *
 * @method static QuestionQuery query()
 */
#[UseEloquentBuilder(QuestionQuery::class)]
final class Question extends Model
{
    /**
     * @return BelongsTo<Bank, $this>
     */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    /**
     * @return BelongsTo<Version, $this>
     */
    public function latest(): BelongsTo
    {
        return $this->belongsTo(Version::class, 'latest_version_id');
    }

    /**
     * @return BelongsTo<Version, $this>
     */
    public function usable(): BelongsTo
    {
        return $this->belongsTo(Version::class, 'usable_version_id');
    }

    /**
     * @return HasMany<Version, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(Version::class)->orderByDesc('version');
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'question_tag_links')->orderBy('name');
    }

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return ['type' => QuestionKind::class];
    }
}
