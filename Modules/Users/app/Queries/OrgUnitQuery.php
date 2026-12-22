<?php

declare(strict_types=1);

namespace Modules\Users\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Users\Models\OrgUnit;
use UnexpectedValueException;

/**
 * @extends Builder<OrgUnit>
 */
final class OrgUnitQuery extends Builder
{
    /**
     * The id for a new unit. It is needed before the insert because a unit's path ends with its own id.
     */
    public function nextId(): int
    {
        $id = DB::scalar("select nextval(pg_get_serial_sequence('org_units', 'id'))");

        throw_unless(is_int($id), UnexpectedValueException::class);

        return $id;
    }

    /**
     * A unit and everything under it.
     */
    public function inSubtreeOf(string $path): self
    {
        return $this->whereRaw('path <@ ?::ltree', [$path]);
    }
}
