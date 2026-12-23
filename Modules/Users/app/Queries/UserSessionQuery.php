<?php

declare(strict_types=1);

namespace Modules\Users\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Users\Models\UserSession;

/**
 * @extends Builder<UserSession>
 */
final class UserSessionQuery extends Builder
{
    public function of(int $userId): self
    {
        return $this->where('user_id', $userId);
    }

    /**
     * Reads the binary id as text.
     */
    public function withHash(): self
    {
        return $this->select(['user_id', 'ip', 'user_agent', 'created_at', 'last_activity_at'])->selectRaw("encode(id, 'hex') as hash");
    }

    public function whereHash(string $hash): self
    {
        return $this->where('id', '\x'.$hash);
    }
}
