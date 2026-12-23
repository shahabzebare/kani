<?php

declare(strict_types=1);

namespace Modules\Quizzes\Enums;

enum QuizPreset: string
{
    case Practice = 'practice';
    case Midterm = 'midterm';
    case Final = 'final';
    case Custom = 'custom';
}
