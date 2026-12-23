<?php

declare(strict_types=1);

namespace Modules\Users\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Modules\Users\Enums\TokenPurpose;
use Modules\Users\Queries\AccountTokenQuery;

/**
 * The hash is written as PostgreSQL's hexadecimal text form of bytea. It is never read back.
 *
 * @property-read int $id
 * @property-read int $user_id
 * @property-read TokenPurpose $purpose
 * @property-read string|null $payload the new address, for an email change
 * @property-read CarbonImmutable $expires_at
 * @property-read CarbonImmutable|null $used_at
 *
 * @method static AccountTokenQuery query()
 */
#[Hidden(['token_hash'])]
#[UseEloquentBuilder(AccountTokenQuery::class)]
final class AccountToken extends Model
{
    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'purpose' => TokenPurpose::class,
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }
}
