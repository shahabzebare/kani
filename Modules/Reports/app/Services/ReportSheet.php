<?php

declare(strict_types=1);

namespace Modules\Reports\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Modules\Core\Enums\Locale;
use Modules\Reports\Data\ReportFileData;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Sends a report as an Excel file. A second sheet says what it shows, because files travel without the screen.
 */
final readonly class ReportSheet
{
    public function download(ReportFileData $file): BinaryFileResponse
    {
        $path = sys_get_temp_dir().'/'.Str::uuid()->toString().'.xlsx';
        $writer = new Writer(new Options(DEFAULT_COLUMN_WIDTH: 20));
        $writer->openToFile($path);

        $isRightToLeft = Locale::from(app()->getLocale())->direction() === 'rtl';
        $bold = new Style(fontBold: true);

        $writer->getCurrentSheet()->setName($this->sheetName($file->title))->setSheetView(new SheetView(rightToLeft: $isRightToLeft, freezeRow: 2));
        $writer->addRow($this->row($file->headings, $bold));

        foreach ($file->rows as $values) {
            $writer->addRow($this->row($values));
        }

        $writer->addNewSheetAndMakeItCurrent()->setName($this->sheetName(__('reports.file.about')))->setSheetView(new SheetView(rightToLeft: $isRightToLeft));
        $writer->addRows([
            $this->row([$file->title], $bold),
            $this->row([$file->about]),
            $this->row([$file->meaning]),
            $this->row([__('reports.file.made'), CarbonImmutable::now()]),
        ]);
        $writer->close();

        $name = preg_replace('/[^A-Za-z0-9]+/', '-', Str::ascii($file->name));

        return response()->download($path, "{$name}-".now(config()->string('kani.time_zone'))->toDateString().'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    /**
     * @param  list<string|int|float|CarbonImmutable|null>  $values
     */
    private function row(array $values, ?Style $style = null): Row
    {
        return new Row(array_map(fn (string|int|float|CarbonImmutable|null $value): Cell => $this->cell($value, $style), $values));
    }

    private function cell(string|int|float|CarbonImmutable|null $value, ?Style $style): Cell
    {
        if ($value instanceof CarbonImmutable) {
            return Cell::fromValue($value->setTimezone(config()->string('kani.time_zone')), new Style(format: 'yyyy-mm-dd hh:mm'));
        }

        // Text stays text: a name that starts with "=" must not run as a formula.
        return Cell::fromValue($value, $style, detectFormulas: false);
    }

    /**
     * Excel allows 31 letters and not all signs.
     */
    private function sheetName(string $title): string
    {
        return mb_substr(str_replace(['\\', '/', '?', '*', ':', '[', ']'], ' ', $title), 0, 31);
    }
}
