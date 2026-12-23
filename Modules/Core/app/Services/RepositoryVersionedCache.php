<?php

declare(strict_types=1);

namespace Modules\Core\Services;

use Closure;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Core\Contracts\VersionedCache;

final readonly class RepositoryVersionedCache implements VersionedCache
{
    /** Also limits the damage if the server stops between a commit and the new version. */
    private const int ENTRY_SECONDS = 600;

    private const int VERSION_SECONDS = 86400;

    public function __construct(private Repository $cache) {}

    public function remember(string $key, Closure $compute): array
    {
        $version = $this->cache->remember($this->versionKey($key), self::VERSION_SECONDS, fn (): string => Str::random(16));

        return $this->cache->remember("{$key}:{$version}", self::ENTRY_SECONDS, $compute);
    }

    public function forget(string $key): void
    {
        DB::afterCommit(fn (): bool => $this->cache->forget($this->versionKey($key)));
    }

    private function versionKey(string $key): string
    {
        return "{$key}:version";
    }
}
