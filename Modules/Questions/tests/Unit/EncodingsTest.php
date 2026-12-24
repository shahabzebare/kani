<?php

declare(strict_types=1);

use Modules\Questions\Enums\TextEncoding;
use Modules\Questions\Import\Encodings;
use Modules\Questions\Import\TemporaryFile;

/**
 * @return array{TextEncoding|null, string} the encoding found, and the text read with it or with the given one
 */
function decoded(string $bytes, ?TextEncoding $chosen = null): array
{
    [$from, $to, $encodings] = [new TemporaryFile, new TemporaryFile, new Encodings];
    file_put_contents($from->path, $bytes);
    $found = $encodings->detect($from->path);
    $encodings->convert($from->path, $chosen ?? $found ?? TextEncoding::Utf8, $to->path);

    return [$found, (string) file_get_contents($to->path)];
}

function samples(string $bytes): array
{
    $file = new TemporaryFile;
    file_put_contents($file->path, $bytes);

    return new Encodings()->samples($file->path);
}

it('recognises Unicode files', function (string $bytes, TextEncoding $encoding, string $text): void {
    expect(decoded($bytes))->toBe([$encoding, $text]);
})->with([
    'plain' => ['سڵاو', TextEncoding::Utf8, 'سڵاو'],
    'with a mark' => ["\u{FEFF}سڵاو", TextEncoding::Utf8, 'سڵاو'],
    'control characters' => ["a\x0Bb\x00c\td", TextEncoding::Utf8, "abc\td"],
    'UTF-16 of Windows' => ["\xFF\xFE".mb_convert_encoding('سڵاو 😀', 'UTF-16LE', 'UTF-8'), TextEncoding::Utf16LittleEndian, 'سڵاو 😀'],
    'UTF-16 the other way' => ["\xFE\xFF".mb_convert_encoding('سڵاو', 'UTF-16BE', 'UTF-8'), TextEncoding::Utf16BigEndian, 'سڵاو'],
]);

it('never cuts a character in half', function (string $encoding, string $mark): void {
    foreach ([0, 1, 2, 3] as $shift) {
        $text = str_repeat('a', $shift + 1_048_570).str_repeat('ێ😀', 8);

        expect(decoded($mark.mb_convert_encoding($text, $encoding, 'UTF-8'))[1] === $text)->toBeTrue();
    }
    $text = str_repeat('a', 524_286).str_repeat('😀ێ', 8);
    expect(decoded($mark.mb_convert_encoding($text, $encoding, 'UTF-8'))[1] === $text)->toBeTrue();
})->with([['UTF-8', ''], ['UTF-16LE', "\xFF\xFE"], ['UTF-16BE', "\xFE\xFF"]]);

it('believes the first line of an XML file only when the bytes are not Unicode', function (): void {
    $arabic = (string) UConverter::transcode('<?xml version="1.0" encoding="WINDOWS-1256"?><quiz>ما هي؟</quiz>', TextEncoding::ArabicWindows->converter(), 'UTF-8');

    expect(decoded($arabic))->toBe([TextEncoding::ArabicWindows, '<?xml version="1.0" encoding="WINDOWS-1256"?><quiz>ما هي؟</quiz>'])
        ->and(decoded('<?xml version="1.0" encoding="windows-1256"?>ما')[0])->toBe(TextEncoding::Utf8)
        ->and(decoded("<?xml version=\"1.0\" encoding=\"KOI8-R\"?>\xE3\xC7")[0])->toBeNull();
});

it('shows a teacher how the text looks in each encoding, the likeliest first', function (): void {
    $arabic = samples((string) UConverter::transcode("Hello\nما هي عاصمة العراق؟\n", TextEncoding::ArabicWindows->converter(), 'UTF-8'));
    $western = samples((string) UConverter::transcode("Où est la bibliothèque ?\n", TextEncoding::WesternWindows->converter(), 'UTF-8'));

    expect($arabic[0])->toBe(['encoding' => 'windows-1256', 'lines' => ['ما هي عاصمة العراق؟']])
        ->and($arabic)->toHaveCount(3)
        ->and($western[0])->toBe(['encoding' => 'windows-1252', 'lines' => ['Où est la bibliothèque ?']]);
});
