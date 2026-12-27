<?php

declare(strict_types=1);

namespace Modules\Sis\Services;

use Modules\Sis\Data\UploadColumnData;
use Modules\Sis\Data\UploadData;
use Modules\Sis\Data\UploadRowData;
use Modules\Sis\Enums\UploadField;
use Modules\Sis\Models\Upload;
use Modules\Sis\Models\UploadRow;
use Modules\Sis\Upload\RecogniseColumns;
use Modules\Users\Contracts\OrgUnitDirectory;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Data\UploadedPerson;

final readonly class PresentUploads
{
    private const int SAMPLES = 3;

    public function __construct(
        private UserDirectory $users,
        private OrgUnitDirectory $units,
        private RecogniseColumns $columns,
    ) {}

    /**
     * @param  list<Upload>  $uploads
     * @return list<UploadData>
     */
    public function list(array $uploads): array
    {
        $people = $this->users->findMany(array_values(array_unique(array_filter(array_map(fn (Upload $upload): ?int => $upload->uploaded_by, $uploads), is_int(...)))));

        return array_map(fn (Upload $upload): UploadData => UploadData::of($upload, $people[$upload->uploaded_by ?? 0]->name ?? null), $uploads);
    }

    /**
     * @return list<UploadColumnData>
     */
    public function columns(Upload $upload): array
    {
        $rows = UploadRow::query()->of($upload->id)->inOrder()->limit(20)->get(['row_number', 'cells'])->all();
        $columns = [];

        foreach ($upload->headers as $index => $title) {
            $cells = array_filter(array_map(fn (UploadRow $row): string => mb_strimwidth($row->cells[$index] ?? '', 0, 40, '…'), $rows), fn (string $cell): bool => $cell !== '');
            $field = $upload->fields[$index] ?? null;

            $columns[] = new UploadColumnData(
                title: $title,
                field: $field === null ? null : UploadField::from($field),
                samples: array_slice(array_values(array_unique($cells)), 0, self::SAMPLES),
                isSecret: $this->columns->isSecret($title),
            );
        }

        return $columns;
    }

    /**
     * @param  list<UploadRow>  $rows
     * @return list<UploadRowData>
     */
    public function rows(Upload $upload, array $rows): array
    {
        $ids = [$upload->default_unit_id];

        foreach ($rows as $row) {
            foreach ($row->changes['home_org_unit_id'] ?? [] as $id) {
                $ids[] = $id === null ? null : (int) $id;
            }
        }

        $names = [];

        foreach ($this->units->findMany(array_values(array_filter($ids, is_int(...)))) as $id => $unit) {
            $names[$id] = $unit->name;
        }

        return array_map(fn (UploadRow $row): UploadRowData => $this->row($row, $names), $rows);
    }

    /**
     * @param  array<int, string>  $units
     */
    private function row(UploadRow $row, array $units): UploadRowData
    {
        $person = new UploadedPerson(...$row->person ?? []);
        $names = [$person->givenName, $person->fatherName, $person->grandfatherName, $person->familyName];
        $changes = [];

        foreach ($row->changes as $column => [$before, $after]) {
            $isUnit = $column === 'home_org_unit_id';

            $changes[] = [
                'field' => $isUnit ? UploadField::Unit->value : $column,
                'before' => $isUnit && $before !== null ? $units[(int) $before] ?? $before : $before,
                'after' => $isUnit ? $units[(int) $after] ?? $after : $after,
            ];
        }

        return new UploadRowData(
            row: $row->row_number,
            status: $row->status,
            name: implode(' ', array_filter($names, is_string(...))),
            number: $person->studentNumber ?? $person->staffNumber ?? $person->username ?? '',
            unit: $person->unit ?? $units[$person->defaultUnitId ?? 0] ?? null,
            changes: $changes,
            notes: $row->notes,
            url: $row->user_id === null ? null : route('admin.users.show', $row->user_id, false),
        );
    }
}
