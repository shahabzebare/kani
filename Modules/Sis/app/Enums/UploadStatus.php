<?php

declare(strict_types=1);

namespace Modules\Sis\Enums;

/**
 * Where the upload of a list of people is. The text is sis.upload.status.{value}.
 */
enum UploadStatus: string
{
    case AwaitingEncoding = 'awaiting_encoding';
    case AwaitingColumns = 'awaiting_columns';
    /** The file is read, or its rows are checked again. */
    case Reading = 'reading';
    case Ready = 'ready';
    case Saving = 'saving';
    case Done = 'done';
    case Failed = 'failed';

    public function isWorking(): bool
    {
        return $this === self::Reading || $this === self::Saving;
    }
}
