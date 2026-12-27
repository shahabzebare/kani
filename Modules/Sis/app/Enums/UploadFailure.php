<?php

declare(strict_types=1);

namespace Modules\Sis\Enums;

/**
 * Why an upload stopped. The text is sis.upload.failure.{value}.
 */
enum UploadFailure: string
{
    /** An Excel file, not a CSV file. */
    case Workbook = 'workbook';
    case Empty = 'empty';
    case TooManyRows = 'too_many_rows';
    case Interrupted = 'interrupted';
    /** Accounts were being saved. Those that are saved stay, and the rest can be saved again. */
    case NotFinished = 'not_finished';
}
