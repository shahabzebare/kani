<?php

declare(strict_types=1);

namespace Modules\Grades\Models;

use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Grades\Database\Factories\LetterBandFactory;
use Modules\Grades\Queries\LetterBandQuery;

/**
 * @property-read int $id
 * @property-read int $letter_scheme_id
 * @property-read numeric-string $min_percent
 * @property-read string $code
 * @property-read array<string, string> $label one entry per language
 * @property-read bool $is_pass
 *
 * @method static LetterBandQuery query()
 */
#[UseEloquentBuilder(LetterBandQuery::class)]
#[UseFactory(LetterBandFactory::class)]
#[WithoutTimestamps]
final class LetterBand extends Model
{
    /** @use HasFactory<LetterBandFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'min_percent' => 'decimal:4',
            'label' => 'array',
            'is_pass' => 'boolean',
        ];
    }
}
