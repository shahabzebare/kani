<?php

declare(strict_types=1);

namespace Modules\Communication\Models;

use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Communication\Database\Factories\DiscussionBoardFactory;
use Modules\Communication\Enums\BoardMode;
use Modules\Communication\Queries\DiscussionBoardQuery;

/**
 * @property-read int $id the content item's id
 * @property-read BoardMode $mode
 *
 * @method static DiscussionBoardQuery query()
 */
#[UseEloquentBuilder(DiscussionBoardQuery::class)]
#[UseFactory(DiscussionBoardFactory::class)]
#[WithoutIncrementing]
#[WithoutTimestamps]
final class DiscussionBoard extends Model
{
    /** @use HasFactory<DiscussionBoardFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'mode' => BoardMode::class,
        ];
    }
}
