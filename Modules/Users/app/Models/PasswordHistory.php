<?php

declare(strict_types=1);

namespace Modules\Users\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Modules\Users\Queries\PasswordHistoryQuery;

/**
 * @property-read int $id
 * @property-read int $user_id
 * @property-read string $hash
 *
 * @method static PasswordHistoryQuery query()
 */
#[Table('password_history')]
#[UseEloquentBuilder(PasswordHistoryQuery::class)]
final class PasswordHistory extends Model
{
    public const null UPDATED_AT = null;
}
