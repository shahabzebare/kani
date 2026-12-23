<?php

declare(strict_types=1);

namespace Modules\Users\Enums;

/**
 * Who owns an account's names and numbers.
 */
enum AccountSource: string
{
    case Manual = 'manual';
    case Csv = 'csv';
    case Sis = 'sis';
    case MoodleImport = 'moodle_import';
}
