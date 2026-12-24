<?php

declare(strict_types=1);

namespace Modules\Quizzes\ReadModels;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Modules\Courses\Contracts\ProvidesWaitingWork;
use Modules\Courses\Data\WaitingWorkData;
use Modules\Quizzes\Enums\AttemptState;

/**
 * Students whose quiz has an answer that no computer could mark, such as an essay.
 */
final readonly class WaitingAnswers implements ProvidesWaitingWork
{
    public function waiting(array $courseIds): array
    {
        $rows = DB::table('quizzes as q')
            ->join('content_items as i', 'i.id', '=', 'q.id')
            ->join('course_sections as s', 's.id', '=', 'i.section_id')
            ->join('quiz_attempts as t', 't.quiz_id', '=', 'q.id')
            ->whereIn('q.course_id', $courseIds)
            ->where('t.state', AttemptState::NeedsGrading->value)
            ->whereRaw('not t.is_preview and i.deleted_at is null and s.deleted_at is null')
            ->groupBy('q.id', 'i.id')
            ->selectRaw('q.id, q.course_id, i.title, count(*) as waiting, min(t.submitted_at) as since')
            ->get();
        $work = [];

        /** @var object{id: int, course_id: int, title: string, waiting: int, since: string} $row */
        foreach ($rows as $row) {
            $work[] = new WaitingWorkData('quiz', $row->id, $row->course_id, $row->title, route('quizzes.grading', $row->id, false), $row->waiting, CarbonImmutable::parse($row->since));
        }

        return $work;
    }
}
