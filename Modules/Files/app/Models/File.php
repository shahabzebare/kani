<?php

declare(strict_types=1);

namespace Modules\Files\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Files\Database\Factories\FileFactory;
use Modules\Files\Queries\FileQuery;

/**
 * A named file. It is temporary until a form links it to something.
 *
 * @property-read string $id
 * @property-read int $blob_id
 * @property-read int|null $uploaded_by
 * @property-read string|null $linked_as
 * @property-read string $name
 * @property-read CarbonImmutable $created_at
 * @property-read CarbonImmutable|null $expires_at
 * @property-read FileBlob $blob
 *
 * @method static FileQuery query()
 */
#[UseEloquentBuilder(FileQuery::class)]
#[UseFactory(FileFactory::class)]
final class File extends Model
{
    /** @use HasFactory<FileFactory> */
    use HasFactory;

    use HasUuids;

    public const null UPDATED_AT = null;

    /**
     * @return BelongsTo<FileBlob, $this>
     */
    public function blob(): BelongsTo
    {
        return $this->belongsTo(FileBlob::class);
    }

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }
}
