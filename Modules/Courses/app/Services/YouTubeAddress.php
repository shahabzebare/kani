<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

/**
 * Finds the video in whatever a teacher copies from YouTube.
 */
final readonly class YouTubeAddress
{
    private const array HOSTS = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'music.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com'];

    /**
     * @return array{id: string, start: int}|null null when this isn't the address of one video
     */
    public function parse(string $address): ?array
    {
        $address = mb_trim($address);
        $parts = parse_url(preg_match('~^https?://~i', $address) === 1 ? $address : "https://{$address}");

        if ($parts === false) {
            return null;
        }

        $host = mb_strtolower($parts['host'] ?? '');
        $path = explode('/', mb_trim($parts['path'] ?? '', '/'));
        parse_str($parts['query'] ?? '', $query);

        $id = match (true) {
            $host === 'youtu.be' => $path[0],
            ! in_array($host, self::HOSTS, true) => null,
            $path[0] === 'watch' => $query['v'] ?? null,
            in_array($path[0], ['shorts', 'live', 'embed', 'v'], true) => $path[1] ?? null,
            default => null,
        };

        if (! is_string($id) || preg_match('/^[A-Za-z0-9_-]{11}$/', $id) !== 1) {
            return null;
        }

        return ['id' => $id, 'start' => $this->seconds($query['t'] ?? $query['start'] ?? '')];
    }

    /**
     * Reads "90", "90s" and "1h2m3s".
     *
     * @param  array<array-key, mixed>|string  $time
     */
    private function seconds(array|string $time): int
    {
        if (! is_string($time) || preg_match('/^(?:(\d{1,2})h)?(?:(\d{1,3})m)?(?:(\d{1,6})s?)?$/', $time, $parts) !== 1) {
            return 0;
        }

        return (int) ($parts[1] ?? 0) * 3600 + (int) ($parts[2] ?? 0) * 60 + (int) ($parts[3] ?? 0);
    }
}
