<?php

declare(strict_types=1);

namespace Modules\Courses\Enums;

enum FilePurpose: string
{
    /** The file the item is about. */
    case Main = 'main';
    case Attachment = 'attachment';
    /** An image inside the item's text. */
    case Embedded = 'embedded';
}
