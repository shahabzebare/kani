<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Illuminate\Validation\ValidationException;
use Modules\Users\Data\SyncedPerson;
use Modules\Users\Queries\UserQuery;

/**
 * Turns a person from the student system into clean columns, by the same rules as the account form.
 */
final readonly class SyncedPersonColumns
{
    public function __construct(
        private NormaliseText $normalise,
        private NormalisePhone $phone,
    ) {}

    /**
     * The columns the student system decides. What it doesn't know is left out.
     *
     * @return array<string, string>
     */
    public function owned(SyncedPerson $person): array
    {
        return array_filter([
            'given_name' => $this->normalise->clean($person->givenName),
            'father_name' => $this->normalise->clean($person->fatherName ?? ''),
            'grandfather_name' => $this->normalise->clean($person->grandfatherName ?? ''),
            'family_name' => $this->normalise->clean($person->familyName ?? ''),
            'given_name_latin' => $this->normalise->clean($person->givenNameLatin ?? ''),
            'father_name_latin' => $this->normalise->clean($person->fatherNameLatin ?? ''),
            'grandfather_name_latin' => $this->normalise->clean($person->grandfatherNameLatin ?? ''),
            'family_name_latin' => $this->normalise->clean($person->familyNameLatin ?? ''),
            'student_number' => $this->normalise->westernDigits($this->normalise->clean($person->studentNumber ?? '')),
            'staff_number' => $this->normalise->westernDigits($this->normalise->clean($person->staffNumber ?? '')),
        ], fn (string $value): bool => $value !== '');
    }

    /**
     * The username of a new account: the same as on the account form.
     *
     * @param  array<string, string>  $owned
     */
    public function username(array $owned): string
    {
        return $this->normalise->identifier($owned['student_number'] ?? $owned['staff_number'] ?? '');
    }

    /**
     * Whether an account can be made with it. A slash is fine in a number, not in a username.
     */
    public function isUsername(string $username): bool
    {
        return preg_match('/^[a-z0-9][a-z0-9._@-]{1,99}$/', $username) === 1;
    }

    /**
     * The first column that can't be stored, or null when all can.
     *
     * @param  array<string, string>  $owned
     */
    public function invalid(array $owned): ?string
    {
        if (! isset($owned['given_name'])) {
            return 'given_name';
        }

        foreach (UserQuery::NAME_COLUMNS as $column) {
            if (mb_strlen($owned[$column] ?? '') > 100) {
                return $column;
            }
        }

        foreach (['student_number', 'staff_number'] as $column) {
            if (isset($owned[$column]) && preg_match('/^[A-Za-z0-9._\/-]{1,40}$/', $owned[$column]) !== 1) {
                return $column;
            }
        }

        return null;
    }

    /**
     * @return string|null|false false when there is one but it can't be used
     */
    public function email(SyncedPerson $person): string|false|null
    {
        $email = $this->normalise->identifier($person->email ?? '');

        return match (true) {
            $email === '' => null,
            mb_strlen($email) > 255 => false,
            default => filter_var($email, FILTER_VALIDATE_EMAIL),
        };
    }

    /**
     * @return string|null|false false when there is one but it can't be used
     */
    public function phone(SyncedPerson $person): string|false|null
    {
        if (mb_trim($person->phone ?? '') === '') {
            return null;
        }

        try {
            return $this->phone->normalise($person->phone);
        } catch (ValidationException) {
            return false;
        }
    }
}
