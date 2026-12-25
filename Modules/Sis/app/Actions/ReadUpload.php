<?php

declare(strict_types=1);

namespace Modules\Sis\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Core\Contracts\TextEncodings;
use Modules\Core\Data\TemporaryFile;
use Modules\Core\Enums\TextEncoding;
use Modules\Files\Contracts\FileLibrary;
use Modules\Sis\Enums\UploadFailure;
use Modules\Sis\Enums\UploadField;
use Modules\Sis\Enums\UploadStatus;
use Modules\Sis\Models\Upload;
use Modules\Sis\Models\UploadRow;
use Modules\Sis\Upload\CsvFile;
use Modules\Sis\Upload\RecogniseColumns;
use Modules\Sis\Upload\UnreadableUpload;

/**
 * Reads the file of an upload, throws it away, and checks its rows. When the file has been read before, it only checks
 * them again.
 */
final readonly class ReadUpload
{
    private const int CHUNK = 500;

    public function __construct(
        private FileLibrary $files,
        private TextEncodings $encodings,
        private CsvFile $csv,
        private RecogniseColumns $columns,
        private CheckUpload $checkUpload,
        private StopUpload $stopUpload,
    ) {}

    public function handle(int $uploadId): void
    {
        $upload = Upload::query()->whereKey($uploadId)->where('status', UploadStatus::Reading)->first();

        if (! $upload instanceof Upload) {
            return;
        }

        try {
            if ($upload->file_id !== null && ! $this->read($upload, $upload->file_id)) {
                return;
            }
        } catch (UnreadableUpload $unreadableUpload) {
            $this->stopUpload->handle($upload->id, $unreadableUpload->failure, $unreadableUpload->detail);

            return;
        }

        $known = array_intersect($upload->fields, array_map(fn (UploadField $field): string => $field->value, UploadField::identifying()));

        if ($known === []) {
            $upload->update(['status' => UploadStatus::AwaitingColumns]);
        } else {
            $this->checkUpload->handle($upload->id);
        }
    }

    /**
     * @return bool false when a person has to choose the encoding first
     */
    private function read(Upload $upload, string $fileId): bool
    {
        [$original, $text] = [new TemporaryFile, new TemporaryFile];
        $this->files->copyTo($fileId, $original->path);
        $this->refuseWorkbooks($original->path);
        $encoding = $upload->encoding ?? $this->encodings->detect($original->path);

        if (! $encoding instanceof TextEncoding) {
            $upload->update(['status' => UploadStatus::AwaitingEncoding, 'samples' => $this->encodings->samples($original->path)]);

            return false;
        }

        $this->encodings->convert($original->path, $encoding, $text->path);
        $file = $this->csv->read($text->path);

        DB::transaction(function () use ($upload, $encoding, $file, $fileId): void {
            $rows = [];

            foreach ($file['rows'] as $number => $cells) {
                $rows[] = ['upload_id' => $upload->id, 'row_number' => $number, 'cells' => json_encode($cells, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)];

                if (count($rows) === self::CHUNK) {
                    UploadRow::query()->insert($rows);
                    $rows = [];
                }
            }

            UploadRow::query()->insert($rows);
            $upload->update([
                'encoding' => $encoding,
                'samples' => null,
                'headers' => $file['headers'],
                'fields' => $this->columns->fields($file['headers']),
            ]);
            $this->files->delete([$fileId]);
        });

        return true;
    }

    /**
     * By the contents: a workbook that was renamed to .csv is still a workbook.
     */
    private function refuseWorkbooks(string $path): void
    {
        $start = (string) file_get_contents($path, length: 8);

        throw_if(str_starts_with($start, "PK\x03\x04") || str_starts_with($start, "\xD0\xCF\x11\xE0"), UnreadableUpload::class, UploadFailure::Workbook);
    }
}
