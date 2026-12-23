<?php

declare(strict_types=1);

namespace Modules\Users\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Model;
use Modules\Users\Queries\UserSessionQuery;

/**
 * Where somebody is signed in. The session itself lives in Redis under the same hash.
 *
 * @property-read string $hash the id in hexadecimal, when read with withHash()
 * @property-read int $user_id
 * @property-read string|null $ip
 * @property-read string|null $user_agent
 * @property-read CarbonImmutable $created_at
 * @property-read CarbonImmutable $last_activity_at
 *
 * @method static UserSessionQuery query()
 */
#[UseEloquentBuilder(UserSessionQuery::class)]
#[WithoutIncrementing]
final class UserSession extends Model
{
    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'last_activity_at' => 'datetime',
        ];
    }
}
