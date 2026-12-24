<?php

declare(strict_types=1);

use Modules\Questions\Data\UnitData;
use Modules\Questions\Services\AnswerNumber;

function reads(string $typed, string $target, string $tolerance = '0', array $units = []): bool
{
    $numbers = resolve(AnswerNumber::class);
    $number = $numbers->read($typed, $units);

    return $number !== null && $numbers->isWithin($number, $target, $tolerance);
}

it('compares exact decimals', function (string $typed, string $target, string $tolerance, bool $fits): void {
    expect(reads($typed, $target, $tolerance))->toBe($fits);
})->with([
    ['9.86', '9.81', '0.05', true],
    ['9.76', '9.81', '0.05', true],
    ['9.7599', '9.81', '0.05', false],
    ['9.87', '9.81', '0.05', false],
    ['٩٫٨١', '9.81', '0', true],
    ['.5', '0.5', '0', true],
    ['5.', '5', '0', true],
    ['+5', '5', '0', true],
    ["\u{2212}5", '-5', '0', true],
    ['-0', '0', '0', true],
    ['0.1', '0.10000000000000001', '0', false],
    ['1.5e3', '1500', '0', true],
    ['1.5 x 10^3', '1500', '0', true],
    ['1.5×10^-3', '0.0015', '0', true],
    ['1 500', '1500', '0', true],
    ['1,500', '1500', '0', false],
    ['3,14', '3.14', '0', false],
    ['9.81 m', '9.81', '0', false],
    ['1e400', '1', '0', false],
    ['abc', '0', '0', false],
    ['', '0', '0', false],
    [str_repeat('9', 60), '1', '0', false],
]);

it('knows the units a teacher lists', function (string $typed, bool $fits): void {
    expect(reads($typed, '2.5', '0', [new UnitData('m'), new UnitData('cm', '100')]))->toBe($fits);
})->with([['2.5', true], ['2.5 m', true], ['250 cm', true], ['250cm', true], ['2.5 km', false], ['2.5 M', false]]);
