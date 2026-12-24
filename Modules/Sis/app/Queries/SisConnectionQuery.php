<?php

declare(strict_types=1);

namespace Modules\Sis\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Sis\Models\SisConnection;

/**
 * @extends Builder<SisConnection>
 */
final class SisConnectionQuery extends Builder
{
    public function current(): ?SisConnection
    {
        return $this->first();
    }
}
