<?php

declare(strict_types=1);

use Modules\Core\Contracts\SearchText;

it('makes spellings equal, as the browser does', function (string $typed, string $stored, string $folded): void {
    $text = resolve(SearchText::class);

    expect($text->fold($typed))->toBe($folded)
        ->and($text->fold($stored))->toBe($folded);
})->with(fn (): array => json_decode((string) file_get_contents(dirname(__DIR__, 4).'/tests/search-text.json'), true, flags: JSON_THROW_ON_ERROR));

it('splits what was typed into words', function (string $typed, array $words): void {
    expect(resolve(SearchText::class)->words($typed))->toBe($words);
})->with([
    ['  Azad  Karîm', ['azad', 'karim']],
    ['al-Barzani', ['al', 'barzani']],
    [" \u{200C}- ", []],
]);
