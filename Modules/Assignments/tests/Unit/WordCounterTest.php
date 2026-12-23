<?php

declare(strict_types=1);

use Modules\Assignments\Services\WordCounter;

it('counts words like the browser does', function (?string $html, int $words): void {
    expect((new WordCounter)->count($html))->toBe($words);
})->with(json_decode((string) file_get_contents(__DIR__.'/../fixtures/word-counts.json'), true, flags: JSON_THROW_ON_ERROR));
