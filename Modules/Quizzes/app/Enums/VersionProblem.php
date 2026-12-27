<?php

declare(strict_types=1);

namespace Modules\Quizzes\Enums;

/**
 * Why old answers can't be marked with the newest version of a question.
 */
enum VersionProblem: string
{
    case Same = 'same';
    case Draft = 'draft';
    /** Choices were added or removed, so the answers don't fit. */
    case Choices = 'choices';
    case Essay = 'essay';
}
