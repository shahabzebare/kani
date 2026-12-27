<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;
use OpenSpout\Reader\XLSX\Reader;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reads the Excel files that the app sends.
 */
final class Sheet
{
    /**
     * @param  TestResponse<Response>  $response
     * @return array<string, list<list<mixed>>> rows by the name of their sheet
     */
    public static function read(TestResponse $response): array
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'kani');
        file_put_contents($file, $response->streamedContent());
        $reader = new Reader;
        $reader->open($file);

        $sheets = [];

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $sheets[$sheet->getName()][] = array_values($row->toArray());
            }
        }

        $reader->close();
        File::delete($file);

        return $sheets;
    }
}
