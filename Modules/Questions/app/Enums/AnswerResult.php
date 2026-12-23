<?php

declare(strict_types=1);

namespace Modules\Questions\Enums;

enum AnswerResult: string
{
    case Correct = 'correct';
    case Partial = 'partial';
    case Incorrect = 'incorrect';
    case NotAnswered = 'not_answered';
    /** A person has to read it. */
    case NeedsGrading = 'needs_grading';
}
