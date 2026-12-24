<?php

declare(strict_types=1);

namespace Modules\Questions\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Questions\Models\Tag;

/**
 * @extends Builder<Tag>
 */
final class TagQuery extends Builder
{
    public function inBank(int $bankId): self
    {
        return $this->where('bank_id', $bankId);
    }
}
