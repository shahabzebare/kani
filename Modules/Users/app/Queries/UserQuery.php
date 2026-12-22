<?php

declare(strict_types=1);

namespace Modules\Users\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Users\Models\User;

/**
 * Every reusable condition on users lives here, not in scopes on the model.
 *
 * @extends Builder<User>
 */
final class UserQuery extends Builder
{
    /**
     * Only the columns needed to show a person's name.
     */
    public function selectSummary(): self
    {
        return $this->select(['id', 'username', 'given_name', 'father_name']);
    }
}
