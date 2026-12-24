<?php

declare(strict_types=1);

namespace Modules\Questions\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Modules\Questions\Queries\BankQuery;

/**
 * The questions of one course.
 *
 * @property-read int $id
 * @property-read int|null $course_id
 *
 * @method static BankQuery query()
 */
#[Table('question_banks')]
#[UseEloquentBuilder(BankQuery::class)]
final class Bank extends Model {}
