<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Modules\Quizzes\Data\ExtensionFormData;
use Modules\Quizzes\Models\Quiz;
use Modules\Quizzes\Models\QuizExtension;
use Modules\Quizzes\Services\CampusClock;
use Modules\Quizzes\Services\ExtensionChange;

/**
 * Gives students, or a group, another time or more minutes. An extension that they have already is replaced.
 */
final readonly class SaveExtension
{
    public function __construct(
        private ExtensionChange $extensions,
        private CampusClock $clock,
    ) {}

    /**
     * @param  list<int>  $studentIds  students of the course. Empty for a group
     * @param  int|null  $groupId  a group of the course
     *
     * @throws ValidationException
     */
    public function handle(int $quizId, array $studentIds, ?int $groupId, ExtensionFormData $form, int $userId): void
    {
        $values = [
            'opens_at' => $this->clock->read($form->opensAt),
            'closes_at' => $this->clock->read($form->closesAt),
            'extra_minutes' => $form->extraMinutes,
        ];

        $this->extensions->make($quizId, $studentIds, $groupId, $userId, function (Quiz $quiz) use ($studentIds, $groupId, $form, $userId, $values): void {
            $this->check($quiz, $values['opens_at'], $values['closes_at'], $values['extra_minutes']);

            QuizExtension::query()->upsert(
                array_map(fn (?int $studentId): array => [
                    'quiz_id' => $quiz->id,
                    'course_id' => $quiz->course_id,
                    'student_id' => $studentId,
                    'group_id' => $groupId,
                    ...$values,
                    'reason' => mb_trim($form->reason),
                    'created_by' => $userId,
                    'updated_by' => $userId,
                ], $groupId === null ? $studentIds : [null]),
                ['quiz_id', $groupId === null ? 'student_id' : 'group_id'],
                [...array_keys($values), 'reason', 'updated_by', 'updated_at'],
            );
        });
    }

    /**
     * Refuses what would leave the student with no time, or with nothing new.
     *
     * @throws ValidationException
     */
    private function check(Quiz $quiz, ?CarbonImmutable $opensAt, ?CarbonImmutable $closesAt, ?int $minutes): void
    {
        $opens = $opensAt ?? $quiz->opens_at;
        $closes = $closesAt ?? $quiz->closes_at?->addMinutes($minutes ?? 0);

        $problem = match (true) {
            ! $opensAt instanceof CarbonImmutable && ! $closesAt instanceof CarbonImmutable && $minutes === null => ['extraMinutes', 'nothing'],
            $minutes !== null && $quiz->time_limit_seconds === null && ($closesAt instanceof CarbonImmutable || $quiz->closes_at === null) => ['extraMinutes', 'no_limit'],
            $closes !== null && $opens !== null && $closes <= $opens => ['closesAt', 'closes_first'],
            $closes?->isPast() === true => ['closesAt', 'over'],
            default => null,
        };

        throw_if($problem !== null, ValidationException::withMessages([$problem[0] ?? '' => __('quizzes.extensions.'.($problem[1] ?? ''))]));
    }
}
