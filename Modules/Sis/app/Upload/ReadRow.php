<?php

declare(strict_types=1);

namespace Modules\Sis\Upload;

use Modules\Sis\Enums\RowNote;
use Modules\Sis\Enums\UploadField;
use Modules\Sis\Models\Upload;
use Modules\Users\Data\UploadedPerson;

/**
 * Makes a person of the cells of a row, as the columns of the upload say.
 */
final readonly class ReadRow
{
    public function __construct(
        private CellText $text,
        private FullName $fullName,
    ) {}

    /**
     * @param  list<string>  $cells
     */
    public function person(Upload $upload, array $cells): UploadedPerson
    {
        $values = $this->values($upload, $cells);
        $name = $this->names($values, UploadField::FullName, [UploadField::GivenName, UploadField::FatherName, UploadField::GrandfatherName, UploadField::FamilyName]);
        $latin = $this->names($values, UploadField::FullNameLatin, [UploadField::GivenNameLatin, UploadField::FatherNameLatin, UploadField::GrandfatherNameLatin, UploadField::FamilyNameLatin]);

        return new UploadedPerson(
            studentNumber: $this->number($values, UploadField::StudentNumber, $upload->student_digits),
            staffNumber: $this->number($values, UploadField::StaffNumber, $upload->staff_digits),
            username: $values[UploadField::Username->value] ?? null,
            givenName: $name[0],
            fatherName: $name[1],
            grandfatherName: $name[2],
            familyName: $name[3],
            givenNameLatin: $latin[0],
            fatherNameLatin: $latin[1],
            grandfatherNameLatin: $latin[2],
            familyNameLatin: $latin[3],
            email: $values[UploadField::Email->value] ?? null,
            phone: $values[UploadField::Phone->value] ?? null,
            unit: $values[UploadField::Unit->value] ?? null,
            defaultUnitId: $upload->default_unit_id,
        );
    }

    /**
     * What is wrong with the row itself, so that it can't be used.
     *
     * @param  list<string>  $cells
     * @return array{code: string, params: array<string, string>}|null
     */
    public function problem(Upload $upload, array $cells): ?array
    {
        $values = $this->values($upload, $cells);

        foreach ($cells as $cell) {
            if (mb_strlen($cell) > CsvFile::LONGEST_CELL) {
                return ['code' => RowNote::CellTooLong->value, 'params' => []];
            }
        }

        // A comma inside a name, without quotation marks, moves everything behind it by one column.
        if (implode('', array_slice($cells, count($upload->headers))) !== '') {
            return ['code' => RowNote::TooManyCells->value, 'params' => []];
        }

        foreach ([UploadField::StudentNumber, UploadField::StaffNumber] as $field) {
            if ($this->text->isCut($this->text->number($values[$field->value] ?? ''))) {
                return ['code' => RowNote::NumberCut->value, 'params' => ['number' => $values[$field->value] ?? '']];
            }
        }

        foreach (UploadField::cases() as $field) {
            if (preg_match('/[?\x{FFFD}]/u', $values[$field->value] ?? '') === 1 && ! in_array($field, [UploadField::Email, UploadField::Phone], true)) {
                return ['code' => RowNote::LettersLost->value, 'params' => ['field' => $field->value]];
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $cells
     * @return array<string, string> the cells that aren't empty, by field
     */
    private function values(Upload $upload, array $cells): array
    {
        $values = [];

        foreach ($upload->fields as $column => $field) {
            $value = $cells[$column] ?? '';

            if ($field !== null && $value !== '') {
                $values[$field] = $value;
            }
        }

        return $values;
    }

    /**
     * A column "Name" holds the whole name, unless there are other columns for the father or the family.
     *
     * @param  array<string, string>  $values
     * @param  array{UploadField, UploadField, UploadField, UploadField}  $parts
     * @return array{string|null, string|null, string|null, string|null}
     */
    private function names(array $values, UploadField $whole, array $parts): array
    {
        [$given, $father, $grandfather, $family] = array_map(fn (UploadField $part): ?string => $values[$part->value] ?? null, $parts);
        $name = $values[$whole->value] ?? null;

        return $name !== null && [$given, $father, $grandfather, $family] === [null, null, null, null]
            ? $this->fullName->split($name)
            : [$given ?? $name, $father, $grandfather, $family];
    }

    /**
     * @param  array<string, string>  $values
     */
    private function number(array $values, UploadField $field, ?int $digits): ?string
    {
        return isset($values[$field->value]) ? $this->text->pad($this->text->number($values[$field->value]), $digits) : null;
    }
}
