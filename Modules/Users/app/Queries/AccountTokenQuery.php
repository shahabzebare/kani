<?php

declare(strict_types=1);

namespace Modules\Users\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Users\Enums\TokenPurpose;
use Modules\Users\Models\AccountToken;

/**
 * @extends Builder<AccountToken>
 */
final class AccountTokenQuery extends Builder
{
    public static function hash(string $token): string
    {
        return '\x'.hash('sha256', $token);
    }

    public function open(): self
    {
        return $this->whereNull('used_at');
    }

    /**
     * The token behind a link that still works, or null when it is unknown, used or expired.
     */
    public function findUsable(string $token, TokenPurpose ...$purposes): ?AccountToken
    {
        return $this->usable(...$purposes)->where('token_hash', self::hash($token))->first();
    }

    /**
     * The token behind the code of a paper slip, by the hash that ActivationCode makes of it.
     */
    public function findUsableHash(string $hash): ?AccountToken
    {
        return $this->usable(TokenPurpose::Activation)->where('token_hash', $hash)->first();
    }

    public function usable(TokenPurpose ...$purposes): self
    {
        return $this->open()->whereIn('purpose', $purposes)->where('expires_at', '>', now());
    }
}
