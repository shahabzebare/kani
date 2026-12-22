<?php

declare(strict_types=1);

namespace Modules\Files\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Files\Casts\HexBytes;
use Modules\Files\Database\Factories\FileBlobFactory;
use Modules\Files\Enums\ScanStatus;
use Modules\Files\Queries\FileBlobQuery;

/**
 * The contents of a file. The same contents are stored once, however many people upload them.
 *
 * @property-read int $id
 * @property-read int $size_bytes
 * @property-read string $sha256
 * @property-read string $mime_type
 * @property-read string $disk
 * @property-read ScanStatus $scan_status
 * @property-read CarbonImmutable $created_at
 *
 * @method static FileBlobQuery query()
 */
#[UseEloquentBuilder(FileBlobQuery::class)]
#[UseFactory(FileBlobFactory::class)]
final class FileBlob extends Model
{
    /** @use HasFactory<FileBlobFactory> */
    use HasFactory;

    public const null UPDATED_AT = null;

    /**
     * Where contents with this hash are kept on the disk.
     */
    public static function pathFor(string $sha256): string
    {
        return 'blobs/'.mb_substr($sha256, 0, 2).'/'.mb_substr($sha256, 2, 2).'/'.$sha256;
    }

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'sha256' => HexBytes::class,
            'scan_status' => ScanStatus::class,
        ];
    }
}
