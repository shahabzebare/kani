<?php

declare(strict_types=1);

namespace Modules\Sis\Services;

use Modules\Sis\Enums\RowStatus;
use Modules\Sis\Enums\UploadField;
use Modules\Sis\Models\Upload;
use Modules\Sis\Models\UploadRow;
use SplFileObject;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The files that staff get back: an empty one to fill in, and the rows with problems to correct and upload again.
 */
final readonly class UploadCsv
{
    public function template(): StreamedResponse
    {
        return $this->download('people.csv', [array_map(fn (UploadField $field): string => __("sis.upload.field.{$field->value}"), UploadField::template())]);
    }

    public function problems(Upload $upload): StreamedResponse
    {
        return $this->download("problems-{$upload->id}.csv", $this->problemRows($upload));
    }

    /**
     * @return iterable<list<string>>
     */
    private function problemRows(Upload $upload): iterable
    {
        yield [...$upload->headers, __('sis.upload.column.row'), __('sis.upload.column.problem')];

        foreach (UploadRow::query()->of($upload->id)->where('status', RowStatus::Error)->select(['row_number', 'cells', 'notes'])->lazyById(500) as $row) {
            $cells = array_pad(array_slice($row->cells, 0, count($upload->headers)), count($upload->headers), '');

            yield [...$cells, (string) $row->row_number, implode(' ', array_map($this->text(...), $row->notes))];
        }
    }

    /**
     * @param  array{code: string, params: array<string, string>}  $note
     */
    private function text(array $note): string
    {
        $params = $note['params'];

        foreach (['field', 'fields'] as $name) {
            if (isset($params[$name])) {
                $params[$name] = implode(', ', array_map(fn (string $field): string => __("sis.upload.field.{$field}"), explode(', ', $params[$name])));
            }
        }

        return __("sis.upload.note.{$note['code']}", $params);
    }

    /**
     * @param  iterable<list<string>>  $rows
     */
    private function download(string $name, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows): void {
            $output = new SplFileObject('php://output', 'wb');

            // Without this mark Excel shows Kurdish and Arabic letters as signs.
            $output->fwrite("\u{FEFF}");

            foreach ($rows as $row) {
                $output->fputcsv(array_map($this->safe(...), $row), escape: '');
            }
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Excel runs a text that starts with one of these signs as a formula. Some versions also take their wide forms. It also
     * removes the zeros at the start of a number, and the end of a long one. The mark in front prevents both, and CellText
     * takes it away again when the file comes back.
     */
    private function safe(string $text): string
    {
        return preg_match('/^\s*[=+\-@\x{FF1D}\x{FF0B}\x{FF0D}\x{FF20}]|^0\d+$|^\d{12,}$/u', $text) === 1 ? "'{$text}" : $text;
    }
}
