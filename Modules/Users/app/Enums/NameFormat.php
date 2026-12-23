<?php

declare(strict_types=1);

namespace Modules\Users\Enums;

/**
 * How many of a person's four names the site shows.
 */
enum NameFormat: string
{
    case Two = 'two';
    case Three = 'three';
    case Full = 'full';
}
