<?php

declare(strict_types=1);

namespace Modules\Grades\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Grades\Models\LetterScheme;

/**
 * @extends Builder<LetterScheme>
 */
final class LetterSchemeQuery extends Builder
{
    /**
     * The scheme with this id, or the university's default.
     */
    public function pick(?int $id): self
    {
        return $id === null ? $this->where('is_default', true) : $this->whereKey($id);
    }
}
