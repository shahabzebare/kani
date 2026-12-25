<?php

declare(strict_types=1);

namespace Modules\Sis\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Modules\Core\Enums\TextEncoding;
use Modules\Sis\Enums\UploadFailure;
use Modules\Sis\Enums\UploadField;
use Modules\Sis\Enums\UploadStatus;
use Modules\Sis\Queries\UploadQuery;

/**
 * A list of people that somebody uploads, from the file to the saved accounts.
 *
 * @property-read int $id
 * @property-read int|null $uploaded_by
 * @property-read string|null $file_id
 * @property-read string $file_name
 * @property-read TextEncoding|null $encoding
 * @property-read list<array{encoding: string, lines: list<string>}>|null $samples
 * @property-read list<string> $headers
 * @property-read list<value-of<UploadField>|null> $fields what each column holds
 * @property-read int|null $default_unit_id
 * @property-read int|null $student_digits
 * @property-read int|null $staff_digits
 * @property-read array{student_number?: int, staff_number?: int} $likely_digits
 * @property-read UploadStatus $status
 * @property-read UploadFailure|null $failure_code
 * @property-read string|null $failure_detail
 * @property-read CarbonImmutable $created_at
 * @property-read CarbonImmutable $expires_at
 *
 * @method static UploadQuery query()
 */
#[Table('user_uploads')]
#[UseEloquentBuilder(UploadQuery::class)]
final class Upload extends Model
{
    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'encoding' => TextEncoding::class,
            'samples' => 'array',
            'headers' => 'array',
            'fields' => 'array',
            'likely_digits' => 'array',
            'status' => UploadStatus::class,
            'failure_code' => UploadFailure::class,
            'created_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
        ];
    }
}
