<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Illuminate\Support\Facades\DB;
use Modules\Quizzes\Models\Quiz;
use Modules\Quizzes\ReadModels\ExtendedTimes;

/**
 * Gives a quiz the times that count for one student, so that nothing after it has to know about extensions.
 */
final readonly class StudentTimes
{
    public function __construct(private ExtendedTimes $times) {}

    public function of(Quiz $quiz, int $studentId): Quiz
    {
        return $this->ofMany($quiz, [$studentId])[$studentId];
    }

    /**
     * @param  list<int>  $studentIds
     * @return array<int, Quiz> keyed by student id. The quiz itself for everyone who has the times of the class
     */
    public function ofMany(Quiz $quiz, array $studentIds): array
    {
        $found = array_fill_keys($studentIds, $quiz);

        /** @var iterable<object{student_id: int, opens_at: string|null, closes_at: string|null, time_limit_seconds: int|null}> $rows */
        $rows = DB::table('quizzes as q')
            ->joinSub($this->times->ofQuiz($quiz->id), 'x', 'x.quiz_id', '=', 'q.id')
            ->where('q.id', $quiz->id)
            ->whereIntegerInRaw('x.student_id', $studentIds)
            ->whereRaw(ExtendedTimes::IS_OWN)
            ->selectRaw('x.student_id, '.ExtendedTimes::OPENS_AT.' as opens_at, '.ExtendedTimes::CLOSES_AT.' as closes_at, '.ExtendedTimes::TIME_LIMIT.' as time_limit_seconds')
            ->get();

        foreach ($rows as $row) {
            $own = clone $quiz;
            // In sync, so that the times of one student can never be saved for the class.
            $own->setRawAttributes([...$quiz->getAttributes(), 'opens_at' => $row->opens_at, 'closes_at' => $row->closes_at, 'time_limit_seconds' => $row->time_limit_seconds], sync: true);
            $found[$row->student_id] = $own;
        }

        return $found;
    }

    /**
     * @return list<int> everyone who has an extension of their own or through a group
     */
    public function studentIds(Quiz $quiz): array
    {
        $ids = DB::query()->fromSub($this->times->ofQuiz($quiz->id), 'x')->orderBy('x.student_id')->pluck('x.student_id');

        return array_values(array_filter($ids->all(), is_int(...)));
    }
}
