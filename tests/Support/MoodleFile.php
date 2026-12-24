<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Facades\Auth;
use Modules\Courses\Models\Course;
use Modules\Files\Actions\StoreUpload;
use Modules\Questions\Actions\ConfirmImport;
use Modules\Questions\Actions\StartImport;
use Modules\Questions\Data\ImportFormData;
use Modules\Questions\Models\Category;
use Modules\Questions\Models\ImportBatch;
use Modules\Questions\Services\QuestionBanks;

/**
 * Question files as Moodle writes them, for tests of the import.
 */
final class MoodleFile
{
    /** A dot of one pixel. */
    public const string PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    public static function xml(string ...$questions): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>'."\n<quiz>\n".implode("\n", $questions)."\n</quiz>\n";
    }

    public static function category(string $path, string $more = ''): string
    {
        return "<question type=\"category\"><category><text>{$path}</text></category>{$more}</question>";
    }

    /**
     * @param  string  $files  <file> elements beside the text
     */
    public static function question(string $type, string $inside = '', string $text = '<p>What is the value of g?</p>', string $name = 'Gravity', string $files = ''): string
    {
        return <<<XML
              <question type="{$type}">
                <name><text>{$name}</text></name>
                <questiontext format="html"><text><![CDATA[{$text}]]></text>{$files}</questiontext>
                <generalfeedback format="html"><text></text></generalfeedback>
                <defaultgrade>1.0000000</defaultgrade>
                <penalty>0.3333333</penalty>
                <hidden>0</hidden>
                {$inside}
              </question>
            XML;
    }

    public static function answer(string $text, int|string $fraction, string $feedback = '', string $more = ''): string
    {
        return "<answer fraction=\"{$fraction}\" format=\"html\"><text><![CDATA[{$text}]]></text><feedback format=\"html\"><text><![CDATA[{$feedback}]]></text></feedback>{$more}</answer>";
    }

    /**
     * A small question of a type that works.
     */
    public static function essay(string $name = 'Essay', string $text = '<p>Explain the first law.</p>', string $more = ''): string
    {
        return self::question('essay', '<responseformat>editor</responseformat><responsefieldlines>15</responsefieldlines><attachments>0</attachments>'.$more, $text, $name);
    }

    /**
     * Uploads a file as the person who is signed in and has it read.
     */
    public static function import(Course $course, string $contents, string $name = 'questions.xml', bool $useCategories = true): ImportBatch
    {
        $userId = (int) Auth::id();
        $fileId = resolve(StoreUpload::class)->handle(Uploads::make($name, $contents), $userId)->id;
        $bank = resolve(QuestionBanks::class)->of($course->id);
        $categoryId = Category::query()->inBank($bank->id)->orderBy('id')->firstOrFail()->id;

        return ImportBatch::query()->findOrFail(resolve(StartImport::class)->handle($bank->id, new ImportFormData($fileId, $categoryId, $useCategories), $userId));
    }

    public static function confirm(ImportBatch $batch, bool $asDrafts = false): ImportBatch
    {
        resolve(ConfirmImport::class)->handle($batch->id, $asDrafts, (int) Auth::id());

        return $batch->refresh();
    }
}
