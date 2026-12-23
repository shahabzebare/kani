<?php

declare(strict_types=1);

namespace Modules\Courses\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Courses\Models\AcademicTerm;

/**
 * @extends Builder<AcademicTerm>
 */
final class AcademicTermQuery extends Builder
{
    public function newestFirst(): self
    {
        return $this->latest('starts_on')->orderByDesc('id');
    }
}
