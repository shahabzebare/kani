<?php

declare(strict_types=1);

use Modules\Files\Services\CleanFileName;

it('makes names safe to save', function (string $name, string $clean): void {
    expect(new CleanFileName()->clean($name))->toBe($clean);
})->with([
    ['Lecture 03.pdf', 'Lecture 03.pdf'],
    ['وانە ٣.pdf', 'وانە ٣.pdf'],
    ['a/b\\c:d*e?"f<g>h|i.txt', 'abcdefghi.txt'],
    ["new\nline\0.txt", 'newline.txt'],
    ['../../.htaccess', 'htaccess'],
    ['.pdf', 'pdf'],
    ['', 'file'],
    ['   ', 'file'],
    [str_repeat('ا', 300).'.pdf', str_repeat('ا', 251).'.pdf'],
    ["e\u{0301}.txt", "\u{00e9}.txt"],
]);
