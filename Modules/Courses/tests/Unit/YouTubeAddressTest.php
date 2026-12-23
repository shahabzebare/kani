<?php

declare(strict_types=1);

use Modules\Courses\Services\YouTubeAddress;

it('finds the video in every kind of address', function (string $address, int $start): void {
    expect(new YouTubeAddress()->parse($address))->toBe(['id' => 'dQw4w9WgXcQ', 'start' => $start]);
})->with([
    ['https://www.youtube.com/watch?v=dQw4w9WgXcQ', 0],
    ['youtube.com/watch?v=dQw4w9WgXcQ&t=90', 90],
    ['https://youtu.be/dQw4w9WgXcQ?si=abc&t=1h2m3s', 3723],
    ['https://m.youtube.com/shorts/dQw4w9WgXcQ', 0],
    ['https://www.youtube.com/live/dQw4w9WgXcQ?feature=share', 0],
    ['https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?start=12', 12],
    [' https://youtu.be/dQw4w9WgXcQ?t=soon ', 0],
    ['https://youtu.be/dQw4w9WgXcQ?t[]=1', 0],
]);

it('refuses everything else', function (string $address): void {
    expect(new YouTubeAddress()->parse($address))->toBeNull();
})->with([
    'https://example.org/watch?v=dQw4w9WgXcQ',
    'https://www.youtube.com/@channel',
    'https://www.youtube.com/watch?v=short',
    'https://www.youtube.com/watch',
    'https://youtube.com.example.org/watch?v=dQw4w9WgXcQ',
    'http://',
]);
