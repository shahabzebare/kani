<?php

declare(strict_types=1);

namespace Modules\Quizzes\Enums;

use Modules\Quizzes\Data\ReviewOptionsData;

/**
 * What students see of an attempt, and when.
 */
enum ReviewPreset: string
{
    case Exam = 'exam';
    case Practice = 'practice';
    case MarksAfterClose = 'marks_after_close';
    case Nothing = 'nothing';

    public function options(ReviewPhase $phase): ReviewOptionsData
    {
        if ($phase === ReviewPhase::During) {
            return new ReviewOptionsData(attempt: true, marks: MarksShown::MaxOnly);
        }

        $isClosed = $phase === ReviewPhase::AfterClose;

        return match (true) {
            $this === self::Practice => new ReviewOptionsData(true, true, MarksShown::Shown, true, true),
            $this === self::Exam && $isClosed => new ReviewOptionsData(true, true, MarksShown::Shown, true, false),
            $this === self::MarksAfterClose && $isClosed => new ReviewOptionsData(marks: MarksShown::Shown),
            default => new ReviewOptionsData,
        };
    }

    /**
     * Whether students get their marks only once the quiz has closed.
     */
    public function waitsForClose(): bool
    {
        return $this === self::Exam || $this === self::MarksAfterClose;
    }
}
