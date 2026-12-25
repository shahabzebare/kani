<?php

declare(strict_types=1);

namespace Modules\Sis\Enums;

/**
 * What only the file shows about a row. UploadNote of the Users module has the rest. The text is
 * sis.upload.note.{value}.
 */
enum RowNote: string
{
    // These stop the row.
    /** Several rows have the same number and different contents. */
    case NumberTwice = 'number_twice';
    /** "2.02E+11": Excel has thrown the last digits away. */
    case NumberCut = 'number_cut';
    /** Question marks, because the encoding of the file doesn't have these letters. */
    case LettersLost = 'letters_lost';
    case CellTooLong = 'cell_too_long';
    case TooManyCells = 'too_many_cells';

    // The row still counts.
    case RowRepeated = 'row_repeated';
    case NumberShort = 'number_short';
    case EmailTwice = 'email_twice';
}
