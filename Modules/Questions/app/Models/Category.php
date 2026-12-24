<?php

declare(strict_types=1);

namespace Modules\Questions\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Modules\Questions\Queries\CategoryQuery;

/**
 * @property-read int $id
 * @property-read int $bank_id
 * @property-read int|null $parent_id
 * @property-read string $name
 * @property-read string $name_key
 * @property-read int $position
 * @property-read int $depth 1 at the top
 * @property-read int|null $questions_count see CategoryQuery::withCounts()
 * @property-read int|null $ready_count
 *
 * @method static CategoryQuery query()
 */
#[Table('question_categories')]
#[UseEloquentBuilder(CategoryQuery::class)]
final class Category extends Model {}
