<?php

declare(strict_types=1);

namespace Modules\Questions\Enums;

/**
 * What a teacher has to know about one question of a file. The texts are "questions.import.note.*".
 */
enum ImportNote: string
{
    case Invalid = 'invalid';
    case NoAnswers = 'no_answers';
    case AnswersCount = 'answers_count';
    case AnswerValue = 'answer_value';
    case UnitValue = 'unit_value';
    case MarkValue = 'mark_value';
    case TooLong = 'too_long';
    case Braces = 'braces';
    case Unsupported = 'unsupported';
    case UnsupportedDescription = 'unsupported_description';
    case UnsupportedRandom = 'unsupported_random';

    case ImageMissing = 'image_missing';
    case ImageElsewhere = 'image_elsewhere';
    case ImageTooBig = 'image_too_big';
    case FileLeftOut = 'file_left_out';
    case MediaLeftOut = 'media_left_out';
    case Formula = 'formula';
    case TrueFalseGuessed = 'true_false_guessed';
    case EssayFiles = 'essay_files';
    case UnitPenalty = 'unit_penalty';
    case UnitBefore = 'unit_before';
    case CategoryTooDeep = 'category_too_deep';
    case IdNumberTaken = 'id_number_taken';
    case TagsLeftOut = 'tags_left_out';
    case SameInFile = 'same_in_file';

    case Hidden = 'hidden';
    case OverallFeedback = 'overall_feedback';
    case Hints = 'hints';
    case ReadAsTrueFalse = 'read_as_true_false';
    case NameCut = 'name_cut';

    /**
     * Whether the question loses something. The others only explain.
     */
    public function isWarning(): bool
    {
        return in_array($this, [
            self::ImageMissing, self::ImageElsewhere, self::ImageTooBig, self::FileLeftOut, self::MediaLeftOut, self::Formula,
            self::TrueFalseGuessed, self::EssayFiles, self::UnitPenalty, self::UnitBefore, self::CategoryTooDeep,
            self::IdNumberTaken, self::TagsLeftOut, self::SameInFile,
        ], true);
    }
}
