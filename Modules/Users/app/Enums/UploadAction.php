<?php

declare(strict_types=1);

namespace Modules\Users\Enums;

enum UploadAction: string
{
    case Create = 'create';
    case Update = 'update';
    case Unchanged = 'unchanged';
    case Error = 'error';
}
