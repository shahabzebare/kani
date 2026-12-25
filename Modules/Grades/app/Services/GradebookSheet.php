<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Illuminate\Support\Str;
use Modules\Core\Enums\Locale;
use Modules\Grades\Data\CellData;
use Modules\Grades\Data\ItemFactsData;
use Modules\Grades\Enums\CellFlag;
use Modules\Grades\Enums\PartType;
use Modules\Users\Contracts\UserDirectory;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\EmptyCell;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

/**
 * The gradebook as an Excel file. Marks are numbers, so people can calculate with them.
 */
final readonly class GradebookSheet
{
    /** Keeps memory flat however many students there are. */
    private const int AT_ONCE = 250;

    public function __construct(
        private Roster $roster,
        private UserDirectory $users,
        private GradebookRows $rows,
        private DescribeGradebook $describe,
    ) {}

    /**
     * @param  list<int>|null  $within  limits the students to the people of a group
     * @return string the path of a temporary file. Delete it after sending it.
     */
    public function write(GradebookOutline $outline, bool $isIdentified, ?array $within): string
    {
        $path = sys_get_temp_dir().'/'.Str::uuid()->toString().'.xlsx';
        $writer = new Writer(new Options(DEFAULT_COLUMN_WIDTH: 14));
        $writer->openToFile($path);

        $sheet = $writer->getCurrentSheet();
        // Excel allows 31 letters.
        $sheet->setName(mb_substr(__('grades.title'), 0, 31));
        $sheet->setSheetView(new SheetView(
            rightToLeft: Locale::from(app()->getLocale())->direction() === 'rtl',
            // The names and the titles stay in view.
            freezeRow: 2,
            freezeColumn: $isIdentified ? 'C' : 'B',
        ));

        $columns = $this->columns($outline);
        $writer->addRow(new Row(array_map(fn (string $title): Cell => $this->text($title, new Style(fontBold: true)), [
            ...($isIdentified ? [__('grades.export.number')] : []),
            __('grades.export.name'),
            ...array_column($columns, 'title'),
            __('grades.export.running'), __('grades.export.official'), __('grades.export.letter'), __('grades.export.result'),
        ])));

        $ids = $this->roster->activeIds($outline->gradebook->course_id, $within);

        for ($page = 1; ($page - 1) * self::AT_ONCE < count($ids); $page++) {
            foreach ($this->rows->of($outline, $this->users->page($ids, page: $page, perPage: self::AT_ONCE)->people, $isIdentified) as $row) {
                $writer->addRow(new Row([
                    // As text, so that Excel keeps the zeros at the start.
                    ...($isIdentified ? [$this->text($row->studentNumber ?? '')] : []),
                    $this->text($row->name),
                    ...array_map(fn (array $column): Cell => $column['type'] === PartType::Item
                        ? $this->mark($row->cells[$column['id']] ?? null)
                        : $this->number($row->categories[$column['id']] ?? null), $columns),
                    $this->number($row->running),
                    $this->number($row->official),
                    $this->text($row->letter ?? ''),
                    $this->text(match ($row->isPass) {
                        true => __('grades.passed'),
                        false => __('grades.failed'),
                        null => '',
                    }),
                ]));
            }
        }

        $writer->close();

        return $path;
    }

    /**
     * @return list<array{type: PartType, id: int, title: string}>
     */
    private function columns(GradebookOutline $outline): array
    {
        $columns = [];

        foreach ($this->describe->describe($outline)->parts as $part) {
            // The top category is the course total, which has its own columns at the end.
            if ($part->depth > 0) {
                $columns[] = ['type' => $part->type, 'id' => $part->id, 'title' => $part->item instanceof ItemFactsData ? "{$part->title} / {$part->item->maxPoints}" : "{$part->title} %"];
            }
        }

        return $columns;
    }

    private function mark(?CellData $cell): Cell
    {
        return $cell instanceof CellData && in_array(CellFlag::Excluded, $cell->flags, true)
            ? $this->text(__('grades.flag.excluded'))
            : $this->number($cell?->points);
    }

    private function number(?string $value): Cell
    {
        return $value === null ? new EmptyCell(null) : new NumericCell((float) $value);
    }

    /**
     * Always text: a name that starts with "=" must not run as a formula.
     */
    private function text(string $value, ?Style $style = null): StringCell
    {
        return new StringCell($value, $style);
    }
}
