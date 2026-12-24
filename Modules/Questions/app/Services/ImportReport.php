<?php

declare(strict_types=1);

namespace Modules\Questions\Services;

use Modules\Questions\Models\ImportBatch;
use Modules\Questions\Models\ImportItem;
use SplFileObject;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Every question of a file and what happened to it, as a table for Excel.
 */
final readonly class ImportReport
{
    public function download(ImportBatch $batch): StreamedResponse
    {
        return response()->streamDownload(function () use ($batch): void {
            $output = new SplFileObject('php://output', 'wb');

            // Without this mark Excel shows Kurdish and Arabic letters as signs.
            $output->fwrite("\u{FEFF}");
            $output->fputcsv(array_map(fn (string $column): string => __("questions.import.column.{$column}"), ['number', 'line', 'name', 'type', 'status', 'notes']), escape: '');

            foreach (ImportItem::query()->ofBatch($batch->id)->orderBy('position')->select(['id', 'position', 'line', 'name', 'source_type', 'type', 'status', 'notes'])->lazy(500) as $item) {
                $output->fputcsv([
                    $item->position,
                    $item->line,
                    $this->safe($item->name),
                    $item->type === null ? $this->sourceType($item->source_type) : __("question.kind.{$item->type->value}"),
                    __("questions.import.status.{$item->status->value}"),
                    $this->safe(implode(' ', array_map(fn (array $note): string => __("questions.import.note.{$note['code']}", $note['params']), $item->notes))),
                ], escape: '');
            }
        }, "import-{$batch->id}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Plugins of Moodle bring types that have no name in our languages.
     */
    private function sourceType(string $type): string
    {
        $key = "questions.import.type.{$type}";
        $name = __($key);

        return $name === $key ? $this->safe($type) : $name;
    }

    /**
     * Excel runs a text that starts with one of these as a formula.
     */
    private function safe(string $text): string
    {
        return preg_match('/^[=+\-@\t\r]/', $text) === 1 ? "'{$text}" : $text;
    }
}
