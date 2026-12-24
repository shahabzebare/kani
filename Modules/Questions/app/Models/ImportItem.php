<?php

declare(strict_types=1);

namespace Modules\Questions\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Modules\Questions\Enums\ImportItemStatus;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Queries\ImportItemQuery;

/**
 * One question of a file.
 *
 * @property-read int $id
 * @property-read int $batch_id
 * @property-read int $position from 1
 * @property-read int $line
 * @property-read string $source_type as Moodle calls it
 * @property-read QuestionKind|null $type null when Kani has no such type
 * @property-read string $name
 * @property-read int|null $import_category_id null for the category the teacher chose
 * @property-read ImportItemStatus $status
 * @property-read bool $is_wanted
 * @property-read array{name: string, text: string, general_feedback: string, default_mark: float|int, content: array<array-key, mixed>, search_text: string, status: string, files: list<string>, tags: list<string>, idnumber: string|null}|null $payload
 * @property-read list<array{code: string, params: array<string, string>}> $notes
 * @property-read string|null $fingerprint
 * @property-read int|null $duplicate_of_question_id
 * @property-read int|null $created_question_id
 *
 * @method static ImportItemQuery query()
 */
#[Table('question_import_items')]
#[UseEloquentBuilder(ImportItemQuery::class)]
#[WithoutTimestamps]
final class ImportItem extends Model
{
    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'type' => QuestionKind::class,
            'status' => ImportItemStatus::class,
            'is_wanted' => 'boolean',
            'payload' => 'array',
            'notes' => 'array',
        ];
    }
}
