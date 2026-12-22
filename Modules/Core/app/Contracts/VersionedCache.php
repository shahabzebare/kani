<?php

declare(strict_types=1);

namespace Modules\Core\Contracts;

use Closure;

/**
 * A cache for facts that must never be read stale after they change, such as roles.
 *
 * Every entry is stored under a random version read before it was computed. forget() drops the version once the
 * transaction has committed, so a slower request can only put its old value where nobody looks any more.
 */
interface VersionedCache
{
    /**
     * @template TValue of array
     *
     * @param  Closure(): TValue  $compute  may return only arrays and plain values
     * @return TValue
     */
    public function remember(string $key, Closure $compute): array;

    public function forget(string $key): void;
}
