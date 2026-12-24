<?php

declare(strict_types=1);

namespace Modules\Questions\Enums;

/**
 * Why a whole file, and not one question, can't be imported.
 */
enum ImportFailure: string
{
    case Archive = 'archive';
    case InvalidXml = 'invalid_xml';
    case UnsafeXml = 'unsafe_xml';
    case NotQuestions = 'not_questions';
    case NoQuestions = 'no_questions';
    case TooManyQuestions = 'too_many_questions';
    case TooBig = 'too_big';
    /** A fault of the server while it read the file. */
    case Interrupted = 'interrupted';
    /** A fault of the server while it wrote the questions. None of them was written. */
    case NotWritten = 'not_written';
}
