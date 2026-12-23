<?php

declare(strict_types=1);

namespace Modules\Questions\Enums;

/**
 * How much two spellings of a short answer may differ.
 */
enum TextMatching: string
{
    /** Only capitals and spaces around the answer are forgiven, as in Moodle. */
    case None = 'none';
    /** The same letter typed on Kurdish, Arabic and Persian keyboards counts as the same. */
    case Standard = 'standard';
    /** Also treats the hamza and the final teh as optional. For Arabic answers. */
    case Lenient = 'lenient';
}
