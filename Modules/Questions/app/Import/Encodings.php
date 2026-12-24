<?php

declare(strict_types=1);

namespace Modules\Questions\Import;

use Modules\Questions\Enums\TextEncoding;
use UConverter;

/**
 * Finds out how a file is encoded and writes it again as UTF-8, one megabyte at a time.
 *
 * Old versions of Notepad on Arabic Windows save as Windows-1256, and nothing in such a file says so.
 */
final readonly class Encodings
{
    private const int CHUNK = 1_048_576;

    private const int SAMPLE_LINES = 5;

    /** Counts bytes, because these texts aren't in UTF-8 yet. */
    private const string BYTES = '8bit';

    /** Characters that XML forbids and that no text needs. Copied from Word, some files have them. */
    private const string CONTROL = '/[\x00-\x08\x0B\x0C\x0E-\x1F]+/';

    /**
     * Null when only a person can tell.
     */
    public function detect(string $path): ?TextEncoding
    {
        $start = $this->start($path);

        $marked = match (true) {
            str_starts_with($start, "\xFF\xFE") => TextEncoding::Utf16LittleEndian,
            str_starts_with($start, "\xFE\xFF") => TextEncoding::Utf16BigEndian,
            $this->isUtf8($path) => TextEncoding::Utf8,
            default => null,
        };

        if ($marked instanceof TextEncoding || preg_match('/^\s*<\?xml[^>]*encoding=["\']([\w-]+)["\']/', $start, $declared) !== 1) {
            return $marked;
        }

        return array_find(TextEncoding::uncertain(), fn (TextEncoding $encoding): bool => mb_strtolower($encoding->value) === mb_strtolower($declared[1]));
    }

    /**
     * The first lines with letters that differ, as each encoding shows them. The likeliest comes first.
     *
     * @return list<array{encoding: string, lines: list<string>}>
     */
    public function samples(string $path): array
    {
        $lines = [];
        $file = fopen($path, 'rb');

        while ($file !== false && count($lines) < self::SAMPLE_LINES && ($line = fgets($file, 400)) !== false) {
            if (preg_match('/[\x80-\xFF]/', $line) === 1) {
                $lines[] = (string) preg_replace('/^\s+|\s+$/', '', $line);
            }
        }

        $text = implode('', $lines);
        // Arabic words are rows of such letters. In a Western text they stand alone between plain ones.
        $inRows = mb_strlen(implode('', $this->matches('/[\x80-\xFF]{2,}/', $text)), self::BYTES);
        $isArabic = $inRows * 2 > mb_strlen(implode('', $this->matches('/[\x80-\xFF]/', $text)), self::BYTES);
        $encodings = TextEncoding::uncertain();

        if (! $isArabic) {
            usort($encodings, fn (TextEncoding $a, TextEncoding $b): int => ($b === TextEncoding::WesternWindows) <=> ($a === TextEncoding::WesternWindows));
        }

        return array_map(fn (TextEncoding $encoding): array => [
            'encoding' => $encoding->value,
            'lines' => array_map(fn (string $line): string => mb_strimwidth($this->decode($line, $encoding), 0, 160, '…'), $lines),
        ], $encodings);
    }

    /**
     * Writes a copy in UTF-8, without a byte order mark and without control characters.
     */
    public function convert(string $from, TextEncoding $encoding, string $to): void
    {
        $output = fopen($to, 'wb');
        $isFirst = true;

        foreach ($this->chunks($from, $encoding) as $chunk) {
            $text = $this->decode($chunk, $encoding);

            if ($isFirst && str_starts_with($text, "\u{FEFF}")) {
                $text = mb_substr($text, 1, encoding: 'UTF-8');
            }

            if ($output !== false) {
                fwrite($output, (string) preg_replace(self::CONTROL, '', $text));
            }

            $isFirst = false;
        }
    }

    private function start(string $path): string
    {
        return (string) file_get_contents($path, length: 1024);
    }

    private function isUtf8(string $path): bool
    {
        foreach ($this->chunks($path, TextEncoding::Utf8) as $chunk) {
            if (! mb_check_encoding($chunk, 'UTF-8')) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return iterable<string> parts that never end in the middle of a character
     */
    private function chunks(string $path, TextEncoding $encoding): iterable
    {
        $file = fopen($path, 'rb');
        $rest = '';

        while ($file !== false && ($read = fread($file, self::CHUNK)) !== false && $read !== '') {
            $chunk = $rest.$read;
            $length = mb_strlen($chunk, self::BYTES) - $this->unfinished($chunk, $encoding);
            $rest = mb_substr($chunk, $length, encoding: self::BYTES);

            yield mb_substr($chunk, 0, $length, self::BYTES);
        }

        yield $rest;
    }

    /**
     * How many bytes at the end belong to a character that isn't complete.
     */
    private function unfinished(string $chunk, TextEncoding $encoding): int
    {
        if ($encoding === TextEncoding::Utf8) {
            return preg_match('/(?:[\xC0-\xFF]|[\xE0-\xFF][\x80-\xBF]|[\xF0-\xFF][\x80-\xBF]{2})$/D', mb_substr($chunk, -3, encoding: self::BYTES), $end) === 1 ? mb_strlen($end[0], self::BYTES) : 0;
        }

        if (! in_array($encoding, [TextEncoding::Utf16LittleEndian, TextEncoding::Utf16BigEndian], true)) {
            return 0;
        }

        $length = mb_strlen($chunk, self::BYTES);
        $odd = $length % 2;
        $high = ord($chunk[$length - $odd - ($encoding === TextEncoding::Utf16LittleEndian ? 1 : 2)] ?? "\0");

        return $high >= 0xD8 && $high <= 0xDB ? $odd + 2 : $odd;
    }

    private function decode(string $bytes, TextEncoding $encoding): string
    {
        return match ($encoding) {
            TextEncoding::Utf8 => $bytes,
            TextEncoding::Utf16LittleEndian, TextEncoding::Utf16BigEndian => mb_convert_encoding($bytes, 'UTF-8', $encoding->value),
            default => (string) UConverter::transcode($bytes, 'UTF-8', $encoding->converter()),
        };
    }

    /**
     * @return list<string>
     */
    private function matches(string $pattern, string $text): array
    {
        preg_match_all($pattern, $text, $found);

        return $found[0];
    }
}
