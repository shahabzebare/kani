<?php

declare(strict_types=1);

use Modules\Sis\Upload\FullName;

it('splits a name into its parts and keeps names of two words together', function (string $name, array $parts): void {
    expect(new FullName()->split($name))->toBe($parts);
})->with([
    'one word' => ['Avin', ['Avin', null, null, null]],
    'four words' => ['ئاڤین محەمەد عەلی حەسەن', ['ئاڤین', 'محەمەد', 'عەلی', 'حەسەن']],
    'a longer family name' => ['Avin Mohammed Ali Hassan Zebari', ['Avin', 'Mohammed', 'Ali', 'Hassan Zebari']],
    'words that belong to the next one' => ['عبد الله ابو بكر عمر', ['عبد الله', 'ابو بكر', 'عمر', null]],
    'words that belong to the one before' => ['نور الدين Abdul Rahman Nur al-Din', ['نور الدين', 'Abdul Rahman', 'Nur al-Din', null]],
    'nothing' => [' ', [null, null, null, null]],
]);
