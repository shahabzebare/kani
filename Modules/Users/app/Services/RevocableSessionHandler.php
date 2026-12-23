<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use SessionHandlerInterface;

/**
 * Keeps sessions under the hash of their id, which user_sessions also holds. Any session can then be ended from its
 * row, without checking the database on each request, and the store never holds an id that somebody could steal.
 */
final readonly class RevocableSessionHandler implements SessionHandlerInterface
{
    public function __construct(private SessionHandlerInterface $store) {}

    public static function hash(string $id): string
    {
        return hash('sha256', $id);
    }

    public function open(string $path, string $name): bool
    {
        return $this->store->open($path, $name);
    }

    public function close(): bool
    {
        return $this->store->close();
    }

    public function read(string $id): string
    {
        $hash = self::hash($id);

        return $this->store->read("ended:{$hash}") === '1' ? '' : (string) $this->store->read($hash);
    }

    public function write(string $id, string $data): bool
    {
        return $this->store->write(self::hash($id), $data);
    }

    public function destroy(string $id): bool
    {
        return $this->store->destroy(self::hash($id));
    }

    public function gc(int $max_lifetime): int|false
    {
        return $this->store->gc($max_lifetime);
    }

    /**
     * Ends a session for good. The mark outlives a request that is still running and saves the session afterwards.
     */
    public function end(string $hash): void
    {
        $this->store->write("ended:{$hash}", '1');
        $this->store->destroy($hash);
    }
}
