<?php

declare(strict_types=1);

namespace Modules\Grades\Models;

use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Grades\Database\Factories\LetterSchemeFactory;
use Modules\Grades\Enums\RoundingMode;
use Modules\Grades\Queries\LetterSchemeQuery;

/**
 * @property-read int $id
 * @property-read array<string, string> $name one entry per language
 * @property-read RoundingMode $rounding_mode
 * @property-read int $rounding_decimals
 * @property-read bool $is_default
 * @property-read Collection<int, LetterBand> $bands
 *
 * @method static LetterSchemeQuery query()
 */
#[UseEloquentBuilder(LetterSchemeQuery::class)]
#[UseFactory(LetterSchemeFactory::class)]
final class LetterScheme extends Model
{
    /** @use HasFactory<LetterSchemeFactory> */
    use HasFactory;

    /**
     * @return HasMany<LetterBand, $this>
     */
    public function bands(): HasMany
    {
        return $this->hasMany(LetterBand::class)->orderByDesc('min_percent');
    }

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'name' => 'array',
            'rounding_mode' => RoundingMode::class,
            'is_default' => 'boolean',
        ];
    }
}
