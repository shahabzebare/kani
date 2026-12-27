<?php

declare(strict_types=1);

namespace Modules\Sis\Upload;

use Modules\Sis\Enums\UploadFailure;

/**
 * Reads a CSV file in UTF-8, however its columns are separated and whatever stands above the titles.
 */
final readonly class CsvFile
{
    public const int MOST_ROWS = 20_000;

    /** A longer cell means that a quotation mark is missing, and the rest of the file is in it. */
    public const int LONGEST_CELL = 1000;

    /** Excel uses a semicolon where the comma is a decimal sign, and a tab in "Unicode text". */
    private const array SEPARATORS = [',', ';', "\t", '|'];

    /** The titles are looked for in this many rows. A list may start with the name of the university. */
    private const int TOP = 10;

    public function __construct(
        private CellText $text,
        private RecogniseColumns $columns,
    ) {}

    /**
     * @return array{headers: list<string>, rows: iterable<int, list<string>>} rows without empty ones, by their number in Excel
     */
    public function read(string $path): array
    {
        [$separator, $hasHint] = $this->separator($path);
        [$titleRow, $headers] = $this->headers($path, $separator, $hasHint);

        return ['headers' => $headers, 'rows' => $this->rows($path, $separator, $hasHint, $titleRow, $headers)];
    }

    /**
     * @return array{string, bool} the separator, and whether the first line is only there to tell Excel about it
     */
    private function separator(string $path): array
    {
        if (preg_match('/^"?sep=(.)"?\R/', (string) file_get_contents($path, length: 20), $hint) === 1) {
            return [$hint[1], true];
        }

        $best = self::SEPARATORS[0];
        $most = [0, 1];

        foreach (self::SEPARATORS as $separator) {
            $score = [0, 1];

            foreach ($this->top($path, $separator, false) as $cells) {
                $score = max($score, [$this->columns->count($cells), count($cells)]);
            }

            if ($score > $most) {
                [$best, $most] = [$separator, $score];
            }
        }

        return [$best, false];
    }

    /**
     * The row with the most titles that Kani knows. Without any, the first row with the most cells.
     *
     * @return array{int, list<string>}
     */
    private function headers(string $path, string $separator, bool $hasHint): array
    {
        $found = null;
        $most = [0, 0];

        foreach ($this->top($path, $separator, $hasHint) as $number => $cells) {
            $score = [$this->columns->count($cells), count(array_filter($cells, fn (string $cell): bool => $cell !== ''))];

            if ($score > $most) {
                [$found, $most] = [[$number, $cells], $score];
            }
        }

        throw_if($found === null, UnreadableUpload::class, UploadFailure::Empty);

        [$number, $headers] = $found;

        while (array_last($headers) === '') {
            array_pop($headers);
        }

        return [$number, array_map(fn (string $header): string => mb_strimwidth($header, 0, 100, '…'), $headers)];
    }

    /**
     * @return array<int, list<string>>
     */
    private function top(string $path, string $separator, bool $hasHint): array
    {
        $top = [];

        foreach ($this->records($path, $separator, $hasHint) as $number => $cells) {
            $top[$number] = $cells;

            if (count($top) === self::TOP) {
                break;
            }
        }

        return $top;
    }

    /**
     * @param  list<string>  $headers
     * @return iterable<int, list<string>>
     */
    private function rows(string $path, string $separator, bool $hasHint, int $titleRow, array $headers): iterable
    {
        $secret = array_keys(array_filter($headers, $this->columns->isSecret(...)));
        $count = 0;

        foreach ($this->records($path, $separator, $hasHint) as $number => $cells) {
            if ($number <= $titleRow) {
                continue;
            }

            throw_if(++$count > self::MOST_ROWS, UnreadableUpload::class, UploadFailure::TooManyRows, (string) self::MOST_ROWS);

            // Kani takes no passwords from a file, so it doesn't keep them either.
            foreach ($secret as $column) {
                if (isset($cells[$column])) {
                    $cells[$column] = '';
                }
            }

            yield $number => $cells;
        }

        throw_if($count === 0, UnreadableUpload::class, UploadFailure::Empty);
    }

    /**
     * @return iterable<int, list<string>>
     */
    private function records(string $path, string $separator, bool $hasHint): iterable
    {
        $file = fopen($path, 'rb');
        $number = $hasHint ? -1 : 0;

        while ($file !== false && ($record = fgetcsv($file, separator: $separator, escape: '')) !== false) {
            $number++;
            $cells = array_map(fn (?string $cell): string => mb_substr($this->text->clean($cell ?? ''), 0, self::LONGEST_CELL + 1), $record);

            if ($number > 0 && implode('', $cells) !== '') {
                yield $number => $cells;
            }
        }
    }
}
