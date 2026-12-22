<?php

declare(strict_types=1);

namespace Modules\Users\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Modules\Users\Database\Factories\UserFactory;
use Modules\Users\Queries\UserQuery;

/**
 * @property-read int $id
 * @property-read string $username
 * @property-read string|null $password
 * @property-read string $given_name
 * @property-read string|null $father_name
 * @property-read string|null $remember_token
 * @property-read CarbonImmutable $created_at
 * @property-read CarbonImmutable $updated_at
 *
 * @method static UserQuery query()
 */
#[Hidden(['password', 'remember_token'])]
#[UseEloquentBuilder(UserQuery::class)]
#[UseFactory(UserFactory::class)]
final class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }
}
