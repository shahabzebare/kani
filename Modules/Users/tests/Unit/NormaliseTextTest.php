<?php

declare(strict_types=1);

use Modules\Users\Services\NormaliseText;

it('reads a sign-in identifier from any keyboard', function (string $typed, string $identifier): void {
    expect(new NormaliseText()->identifier($typed))->toBe($identifier);
})->with([
    ['S21034 ', 's21034'],
    ['٢١٠٣٤', '21034'],
    [' Ahmed@UOZ.edu.krd', 'ahmed@uoz.edu.krd'],
]);

it('keeps case and spaces in passwords', function (): void {
    expect(new NormaliseText()->password(' Pass ٤۲ '))->toBe(' Pass 42 ');
});
