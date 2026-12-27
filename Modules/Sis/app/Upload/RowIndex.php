<?php

declare(strict_types=1);

namespace Modules\Sis\Upload;

use Modules\Sis\Enums\RowNote;
use Modules\Users\Data\AccountKeys;
use Modules\Users\Data\UploadedPerson;

/**
 * What only shows when all rows of a file are seen together.
 *
 * @phpstan-type Note array{code: string, params: array<string, string>}
 */
final class RowIndex
{
    /** Shorter numbers are only strange when nearly all others have the same length. */
    private const float SAME_LENGTH = 0.8;

    private const int FEWEST = 5;

    /** @var array<string, list<int>> row numbers by what identifies a person */
    private array $rows = [];

    /** @var array<string, array<string, true>> the different rows with the same email. The same row twice counts once */
    private array $emails = [];

    /** @var array<int, string> a hash of each row */
    private array $contents = [];

    /** @var array<string, array<int, int>> how many numbers have each length, by field */
    private array $lengths = ['student_number' => [], 'staff_number' => []];

    /** @var array{student_number?: int, staff_number?: int}|null */
    private ?array $digits = null;

    public function add(int $row, UploadedPerson $person, AccountKeys $keys): void
    {
        $this->contents[$row] = hash('xxh128', serialize($person));

        foreach ($keys->numbers as $number) {
            $this->rows[$number][] = $row;
        }

        if ($keys->email !== null) {
            $this->emails[$keys->email][$this->contents[$row]] = true;
        }

        foreach ($this->plainNumbers($person) as $field => $number) {
            $length = mb_strlen($number);
            $this->lengths[$field][$length] = ($this->lengths[$field][$length] ?? 0) + 1;
        }
    }

    /**
     * The other rows about the same person.
     *
     * @return Note|null
     */
    public function conflict(int $row, AccountKeys $keys): ?array
    {
        $same = array_values(array_unique(array_merge(...array_map(fn (string $number): array => $this->rows[$number] ?? [], $keys->numbers))));
        sort($same);

        if (count($same) < 2) {
            return null;
        }

        if (array_any($same, fn (int $other): bool => $this->contents[$other] !== $this->contents[$row])) {
            $others = array_values(array_filter($same, fn (int $other): bool => $other !== $row));

            return ['code' => RowNote::NumberTwice->value, 'params' => ['rows' => implode(', ', array_slice($others, 0, 5)).(count($others) > 5 ? ' …' : '')]];
        }

        return $row === $same[0] ? null : ['code' => RowNote::RowRepeated->value, 'params' => ['row' => (string) $same[0]]];
    }

    /**
     * @return array{UploadedPerson, list<Note>} the person as they can be saved, and what staff should know
     */
    public function adjust(UploadedPerson $person, AccountKeys $keys): array
    {
        $notes = [];

        if ($keys->email !== null && count($this->emails[$keys->email] ?? []) > 1) {
            $notes[] = ['code' => RowNote::EmailTwice->value, 'params' => ['email' => $keys->email]];
            $person = $person->withoutEmail();
        }

        foreach ($this->plainNumbers($person) as $field => $number) {
            $digits = $this->likelyDigits()[$field] ?? 0;

            if (mb_strlen($number) < $digits) {
                $notes[] = ['code' => RowNote::NumberShort->value, 'params' => ['number' => $number, 'digits' => (string) $digits]];
            }
        }

        return [$person, $notes];
    }

    /**
     * The length that numbers seem to have, when some are shorter. Excel has then probably removed zeros.
     *
     * @return array{student_number?: int, staff_number?: int}
     */
    public function likelyDigits(): array
    {
        if ($this->digits !== null) {
            return $this->digits;
        }

        $digits = [];

        foreach (['student_number', 'staff_number'] as $field) {
            $lengths = $this->lengths[$field];
            $all = array_sum($lengths);

            foreach ($lengths as $length => $count) {
                if ($all >= self::FEWEST && $count >= $all * self::SAME_LENGTH && min(array_keys($lengths)) < $length) {
                    $digits[$field] = $length;
                }
            }
        }

        return $this->digits = $digits;
    }

    /**
     * @return array{student_number?: string, staff_number?: string}
     */
    private function plainNumbers(UploadedPerson $person): array
    {
        return array_filter(
            ['student_number' => $person->studentNumber, 'staff_number' => $person->staffNumber],
            fn (?string $number): bool => $number !== null && preg_match('/^\d+$/D', $number) === 1,
        );
    }
}
