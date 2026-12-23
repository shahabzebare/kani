<?php

declare(strict_types=1);

namespace Modules\Users\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Users\Models\PasswordHistory;

/**
 * @extends Builder<PasswordHistory>
 */
final class PasswordHistoryQuery extends Builder
{
    public function latestOf(int $userId, int $count): self
    {
        return $this->where('user_id', $userId)->latest('id')->limit($count);
    }
}
