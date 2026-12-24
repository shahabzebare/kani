<?php

declare(strict_types=1);

namespace Modules\Questions\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Modules\Questions\Queries\ImportCategoryQuery;

/**
 * A category of a file and where its questions go. Parents have lower ids than their children.
 *
 * @property-read int $id
 * @property-read int $batch_id
 * @property-read int|null $parent_id
 * @property-read string $path_key
 * @property-read string $name
 * @property-read string $description cleaned HTML
 * @property-read string|null $idnumber
 * @property-read int|null $existing_category_id a category of the bank; null makes a new one
 * @property-read int|null $created_category_id
 *
 * @method static ImportCategoryQuery query()
 */
#[Table('question_import_categories')]
#[UseEloquentBuilder(ImportCategoryQuery::class)]
#[WithoutTimestamps]
final class ImportCategory extends Model {}
