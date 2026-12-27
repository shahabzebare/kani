<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use BcMath\Number;
use Modules\Grades\Contracts\ClassMarks;
use Modules\Grades\Data\ClassBandData;
use Modules\Grades\Data\ClassColumnData;
use Modules\Grades\Data\ClassMarksData;
use Modules\Grades\Data\ItemFactsData;
use Modules\Grades\Data\StudentMarkData;
use Modules\Grades\Enums\Audience;
use Modules\Grades\Enums\TotalKind;
use Modules\Grades\Models\Gradebook;
use Modules\Grades\Models\GradeEntry;
use Modules\Grades\Models\GradeItem;
use Modules\Grades\Models\GradeResult;
use Modules\Grades\Models\LetterBand;

final readonly class EloquentClassMarks implements ClassMarks
{
    public function __construct(
        private OutlineReader $outlines,
        private Roster $roster,
        private OfficialTotal $official,
        private EffectiveMark $effective,
        private DescribeGradebook $describe,
    ) {}

    public function total(int $courseId, TotalKind $kind): ?ClassMarksData
    {
        $gradebook = Gradebook::query()->find($courseId);

        if (! $gradebook instanceof Gradebook) {
            return null;
        }

        $outline = $this->outlines->read($gradebook);
        $students = $this->roster->activeIds($courseId);
        $marks = [];

        foreach (GradeResult::query()->totals($courseId, $students, Audience::Staff)->where('category_id', $outline->root->id)->orderBy('user_id')->get() as $result) {
            $fraction = $kind === TotalKind::SoFar ? $result->running_fraction : $result->final_fraction;

            if ($fraction !== null) {
                $value = Decimal::of($fraction);
                $marks[] = $this->mark($outline, $result->user_id, $value, $this->official->isPass($outline, $this->official->percent($outline, $value)));
            }
        }

        return $this->describe($outline, $marks, count($students));
    }

    public function column(int $courseId, int $columnId): ?ClassMarksData
    {
        $gradebook = Gradebook::query()->find($courseId);
        $outline = $gradebook instanceof Gradebook ? $this->outlines->read($gradebook) : null;
        $item = $outline->items[$columnId] ?? null;

        if (! $outline instanceof GradebookOutline || ! $item instanceof GradeItem) {
            return null;
        }

        $students = $this->roster->activeIds($courseId);
        $marks = [];

        foreach (GradeEntry::query()->inColumns([$columnId])->ofStudents($students)->where('is_excluded', false)->orderBy('user_id')->get() as $entry) {
            $points = $this->effective->points($entry, $item->locked_at !== null);

            if ($points !== null) {
                $points = Decimal::of($points);
                $marks[] = $this->mark($outline, $entry->user_id, Decimal::divide($points, Decimal::of($item->max_points)), $item->pass_points === null ? null : $points >= Decimal::of($item->pass_points));
            }
        }

        return $this->describe($outline, $marks, count($students));
    }

    /**
     * Rounds as the official total does, so that nobody has another letter here than in the gradebook.
     */
    private function mark(GradebookOutline $outline, int $userId, Number $fraction, ?bool $isPass): StudentMarkData
    {
        $letter = $this->official->band($outline, $this->official->percent($outline, $fraction));
        $band = $outline->scheme->bands->search(fn (LetterBand $band): bool => $band->is($letter));

        return new StudentMarkData($userId, (float) (string) $fraction->mul(100), is_int($band) ? $band : null, $isPass);
    }

    /**
     * @param  list<StudentMarkData>  $marks
     */
    private function describe(GradebookOutline $outline, array $marks, int $students): ClassMarksData
    {
        $gradebook = $this->describe->describe($outline);
        $columns = [];

        foreach ($gradebook->parts as $part) {
            if ($part->item instanceof ItemFactsData) {
                $columns[] = new ClassColumnData($part->id, $part->title);
            }
        }

        return new ClassMarksData(
            marks: $marks,
            students: $students,
            bands: array_map(fn (array $letter): ClassBandData => new ClassBandData($letter['label'], $letter['from'], $letter['isPass']), $this->describe->letters($outline)),
            columns: $columns,
            isUpdating: $gradebook->isUpdating,
        );
    }
}
