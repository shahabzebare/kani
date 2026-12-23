<?php

declare(strict_types=1);

namespace Modules\Assignments\Enums;

enum SubmissionStatus: string
{
    case New = 'new';
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Reopened = 'reopened';
}
