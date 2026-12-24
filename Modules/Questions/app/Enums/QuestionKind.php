<?php

declare(strict_types=1);

namespace Modules\Questions\Enums;

/**
 * The question types, as in question_types.
 */
enum QuestionKind: string
{
    case SingleChoice = 'single_choice';
    case MultiChoice = 'multi_choice';
    case TrueFalse = 'true_false';
    case ShortAnswer = 'short_answer';
    case Numerical = 'numerical';
    case Essay = 'essay';
}
