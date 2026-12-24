<?php

declare(strict_types=1);

namespace Modules\Grades\Enums;

/**
 * The two kinds of things inside a category.
 */
enum PartType: string
{
    case Item = 'item';
    case Category = 'category';
}
