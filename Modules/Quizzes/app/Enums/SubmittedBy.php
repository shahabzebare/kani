<?php

declare(strict_types=1);

namespace Modules\Quizzes\Enums;

enum SubmittedBy: string
{
    case Student = 'student';
    case Timer = 'timer';
    case Deadline = 'deadline';
    case Teacher = 'teacher';
}
