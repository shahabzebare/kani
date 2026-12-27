<?php

declare(strict_types=1);

namespace Modules\Sis\Enums;

/**
 * What will happen or has happened to a row. The text is sis.upload.row.{value}.
 */
enum RowStatus: string
{
    case Create = 'create';
    case Update = 'update';
    case Unchanged = 'unchanged';
    case Error = 'error';
    case Created = 'created';
    case Updated = 'updated';
    /** The same row a second time, or a change that nobody wanted. */
    case LeftOut = 'left_out';
}
