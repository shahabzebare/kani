<?php

declare(strict_types=1);

namespace Modules\Users\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Users\Models\ActivationRun;

/**
 * @extends Builder<ActivationRun>
 */
final class ActivationRunQuery extends Builder
{
    public function newestFirst(): self
    {
        return $this->orderByDesc('id');
    }
}
