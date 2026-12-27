<?php

declare(strict_types=1);

namespace Modules\Sis\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Modules\Sis\Enums\RowStatus;
use Modules\Sis\Queries\UploadRowQuery;

/**
 * One row of an uploaded file. The upload and the row number are its key.
 *
 * @property-read int $upload_id
 * @property-read int $row_number as Excel counts them
 * @property-read list<string> $cells
 * @property-read array{studentNumber: string|null, staffNumber: string|null, username: string|null, givenName: string|null, fatherName: string|null, grandfatherName: string|null, familyName: string|null, givenNameLatin: string|null, fatherNameLatin: string|null, grandfatherNameLatin: string|null, familyNameLatin: string|null, email: string|null, phone: string|null, unit: string|null, defaultUnitId: int|null}|null $person an UploadedPerson
 * @property-read RowStatus|null $status null until the row is checked
 * @property-read list<array{code: string, params: array<string, string>}> $notes
 * @property-read array<string, array{string|null, string}> $changes
 * @property-read string|null $fingerprint
 * @property-read int|null $user_id
 *
 * @method static UploadRowQuery query()
 */
#[Table('user_upload_rows', key: 'row_number', incrementing: false)]
#[UseEloquentBuilder(UploadRowQuery::class)]
#[WithoutTimestamps]
final class UploadRow extends Model
{
    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'cells' => 'array',
            'person' => 'array',
            'status' => RowStatus::class,
            'notes' => 'array',
            'changes' => 'array',
        ];
    }
}
