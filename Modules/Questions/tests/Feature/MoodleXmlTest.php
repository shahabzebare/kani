<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;
use Modules\Courses\Enums\CourseRole;
use Modules\Questions\Enums\ImportFailure;
use Modules\Questions\Enums\ImportFormat;
use Modules\Questions\Enums\ImportItemStatus;
use Modules\Questions\Enums\ImportStatus;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Models\Category;
use Modules\Questions\Models\ImportBatch;
use Modules\Questions\Models\ImportItem;
use Modules\Questions\Models\Question;
use Tests\Support\Campus;
use Tests\Support\MoodleFile;

beforeEach(function (): void {
    Storage::fake('local');
    $this->course = Campus::course();
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->actingAs($this->teacher);
});

/**
 * Reads a file with one question.
 */
function readOne(string $question): ImportItem
{
    $batch = MoodleFile::import(test()->course, MoodleFile::xml($question));

    expect($batch->status)->toBe(ImportStatus::PreviewReady)->and($batch->format)->toBe(ImportFormat::MoodleXml);

    return ImportItem::query()->ofBatch($batch->id)->sole();
}

/**
 * @return list<string>
 */
function codes(ImportItem $item): array
{
    return array_column($item->notes, 'code');
}

it('reads a question with one right answer', function (): void {
    $item = readOne(MoodleFile::question('multichoice', implode('', [
        '<idnumber>PHY-1</idnumber><single>true</single><shuffleanswers>1</shuffleanswers><answernumbering>abc</answernumbering>',
        '<correctfeedback format="html"><text>Your answer is correct.</text></correctfeedback>',
        MoodleFile::answer('<p>9.81</p>', 100, '<p>Yes.</p>'),
        MoodleFile::answer('<p>9.8</p>', '33.33333'),
        MoodleFile::answer('<p>8.9</p>', '-25'),
        '<hint format="html"><text>Think of the Earth</text></hint>',
        '<tags><tag><text>physics</text></tag><tag><text>week  1</text></tag><tag><text></text></tag></tags>',
    ])));

    expect($item->status)->toBe(ImportItemStatus::Ok)
        ->and($item->type)->toBe(QuestionKind::SingleChoice)
        ->and($item->name)->toBe('Gravity')
        ->and($item->line)->toBe(3)
        ->and(codes($item))->toBe(['overall_feedback', 'hints'])
        ->and($item->payload)->toMatchArray(['text' => '<p>What is the value of g?</p>', 'default_mark' => 1, 'status' => 'ready', 'idnumber' => 'PHY-1', 'tags' => ['physics', 'week 1']])
        ->and($item->payload['content']['shuffle'])->toBeTrue()
        ->and(array_column($item->payload['content']['choices'], 'text'))->toBe(['<p>9.81</p>', '<p>9.8</p>', '<p>8.9</p>'])
        ->and(array_column($item->payload['content']['choices'], 'fraction'))->toEqual([1, 0.3333333, -0.25])
        ->and($item->payload['content']['choices'][0]['feedback'])->toBe('<p>Yes.</p>');
});

it('reads a question with several right answers', function (): void {
    $item = readOne(MoodleFile::question('multichoice', '<single>false</single>'.MoodleFile::answer('A', 50).MoodleFile::answer('B', 50).MoodleFile::answer('C', -50)));

    expect($item->status)->toBe(ImportItemStatus::Ok)->and($item->type)->toBe(QuestionKind::MultiChoice);
});

it('reads true or false, also with the words in another language', function (): void {
    $item = readOne(MoodleFile::question('truefalse', MoodleFile::answer('false', 100, 'Right').MoodleFile::answer('true', 0, 'Wrong')));
    expect($item->status)->toBe(ImportItemStatus::Ok)->and($item->payload['content'])->toMatchArray(['correct' => false, 'feedbackTrue' => 'Wrong', 'feedbackFalse' => 'Right']);

    $item = readOne(MoodleFile::question('truefalse', MoodleFile::answer('صح', 100).MoodleFile::answer('خطأ', 0)));
    expect($item->payload['content']['correct'])->toBeTrue()->and(codes($item))->toBe(['true_false_guessed']);

    $item = readOne(MoodleFile::question('truefalse', MoodleFile::answer('true', 100)));
    expect($item->status)->toBe(ImportItemStatus::Error)->and(codes($item))->toBe(['no_answers']);
});

it('reads short answers', function (): void {
    $item = readOne(MoodleFile::question('shortanswer', '<usecase>1</usecase>'.MoodleFile::answer('هەولێر', 100).MoodleFile::answer('Erbil*', 50)));

    expect($item->type)->toBe(QuestionKind::ShortAnswer)
        ->and($item->status)->toBe(ImportItemStatus::Ok)
        ->and($item->payload['content']['caseSensitive'])->toBeTrue()
        ->and(array_column($item->payload['content']['answers'], 'text'))->toBe(['هەولێر', 'Erbil*']);
});

it('reads numbers with units', function (): void {
    $units = '<unitgradingtype>1</unitgradingtype><unitsleft>1</unitsleft><units><unit><multiplier>100</multiplier><unit_name>cm</unit_name></unit><unit><multiplier>1</multiplier><unit_name>m</unit_name></unit></units>';
    $item = readOne(MoodleFile::question('numerical', MoodleFile::answer('٣٫١٤', 100, more: '<tolerance>0.0100000</tolerance>').$units));

    expect($item->status)->toBe(ImportItemStatus::Warning)
        ->and(codes($item))->toBe(['unit_penalty', 'unit_before'])
        ->and($item->payload['content']['answers'][0])->toMatchArray(['value' => '3.14', 'tolerance' => '0.01'])
        ->and(array_column($item->payload['content']['units'], 'unit'))->toBe(['m', 'cm']);

    $item = readOne(MoodleFile::question('numerical', MoodleFile::answer('9,81', 100)));
    expect($item->status)->toBe(ImportItemStatus::Error)->and($item->is_wanted)->toBeFalse();
});

it('reads essays', function (): void {
    $item = readOne(MoodleFile::question('essay', implode('', [
        '<responseformat>editorfilepicker</responseformat><responsefieldlines>90</responsefieldlines><minwordlimit>50</minwordlimit><maxwordlimit></maxwordlimit><attachments>1</attachments>',
        '<graderinfo format="html"><text><![CDATA[<p>Look for both laws.</p>]]></text></graderinfo>',
        '<responsetemplate format="html"><text><![CDATA[<p>Law 1:</p><p>Law 2 &amp; 3:</p>]]></text></responsetemplate>',
    ])));

    expect($item->status)->toBe(ImportItemStatus::Warning)
        ->and(codes($item))->toBe(['essay_files'])
        ->and($item->payload['content'])->toMatchArray(['minWords' => 50, 'maxWords' => null, 'lines' => 40, 'template' => "Law 1:\nLaw 2 & 3:", 'graderInfo' => '<p>Look for both laws.</p>']);
});

it('imports the rest and says why when a type is not supported', function (string $type, string $note): void {
    $batch = MoodleFile::import($this->course, MoodleFile::xml(MoodleFile::question($type, name: 'Capitals'), MoodleFile::essay()));
    $items = ImportItem::query()->ofBatch($batch->id)->orderBy('position')->get();

    expect($batch->counts)->toBe(['ok' => 1, 'unsupported' => 1])
        ->and($items[0]->only(['source_type', 'type', 'name', 'status', 'is_wanted', 'payload']))->toBe(['source_type' => $type, 'type' => null, 'name' => 'Capitals', 'status' => ImportItemStatus::Unsupported, 'is_wanted' => false, 'payload' => null])
        ->and(codes($items[0]))->toBe([$note]);

    MoodleFile::confirm($batch);
    expect(Question::query()->count())->toBe(1);
})->with([
    ['matching', 'unsupported'], ['cloze', 'unsupported'], ['calculated', 'unsupported'], ['ddwtos', 'unsupported'], ['ein_eigener_typ', 'unsupported'],
    ['description', 'unsupported_description'], ['random', 'unsupported_random'],
]);

it('says what is wrong with a question', function (string $type, string $inside, array $notes, string $text = 'Which?'): void {
    $item = readOne(MoodleFile::question($type, $inside, $text));

    expect($item->status)->toBe(ImportItemStatus::Error)->and($item->is_wanted)->toBeFalse()->and($item->notes)->toEqual(array_map(
        fn (array $note): array => ['code' => $note[0], 'params' => array_map(fn (string $value): string => __($value), $note[1] ?? [])],
        $notes,
    ));
})->with([
    'no right choice' => ['multichoice', MoodleFile::answer('A', 0).MoodleFile::answer('B', 0), [['invalid', ['reason' => 'questions.needs_right_choice']]]],
    'an empty choice' => ['multichoice', MoodleFile::answer('A', 100).MoodleFile::answer('<p></p>', 0), [['invalid', ['reason' => 'questions.choice_empty']]]],
    'one choice' => ['multichoice', MoodleFile::answer('A', 100), [['answers_count', ['count' => '1']]]],
    'no answers' => ['shortanswer', '', [['no_answers']]],
    'one of true and false' => ['truefalse', MoodleFile::answer('true', 100), [['no_answers']]],
    'a wrong number' => ['numerical', MoodleFile::answer('9,81', 100, more: '<tolerance>x</tolerance>'), [
        ['answer_value', ['number' => '1', 'field' => 'questions.field.number', 'value' => '9,81']],
        ['answer_value', ['number' => '1', 'field' => 'questions.field.tolerance', 'value' => 'x']],
    ]],
    'a wrong share' => ['shortanswer', MoodleFile::answer('A', 100).MoodleFile::answer('B', 150), [['answer_value', ['number' => '2', 'field' => 'questions.field.share', 'value' => '1.5']]]],
    'an empty answer' => ['shortanswer', MoodleFile::answer('', 100), [['answer_value', ['number' => '1', 'field' => 'questions.field.answer', 'value' => '']]]],
    'a wrong unit' => ['numerical', MoodleFile::answer('1', 100).'<units><unit><unit_name>2m</unit_name><multiplier>1</multiplier></unit></units>', [['unit_value', ['number' => '1', 'value' => '2m']]]],
    'a long answer' => ['shortanswer', MoodleFile::answer(str_repeat('a', 300), 100), [['too_long']]],
    'no text' => ['essay', '', [['invalid', ['reason' => 'questions.text_empty']]], ' '],
    'only invisible text' => ['essay', '', [['invalid', ['reason' => 'questions.text_empty']]], '<p></p>'],
]);

it('says which mark can not be used', function (string $mark): void {
    $item = readOne(str_replace('1.0000000</defaultgrade>', "{$mark}</defaultgrade>", MoodleFile::essay()));

    expect($item->notes)->toBe([['code' => 'mark_value', 'params' => ['value' => $mark]]]);
})->with(['0', '-1', '5000', 'five']);

it('keeps questions that were hidden in Moodle as drafts', function (): void {
    $batch = MoodleFile::import($this->course, str_replace('<hidden>0', '<hidden>1', MoodleFile::xml(MoodleFile::essay())));
    MoodleFile::confirm($batch);

    expect(codes(ImportItem::query()->sole()))->toBe(['hidden'])->and(Question::query()->sole()->usable_version_id)->toBeNull();
});

it('leaves out tags that do not fit and shortens long names', function (): void {
    $tags = implode('', array_map(fn (int $number): string => "<tag><text>t{$number}</text></tag>", range(1, 12)));
    $item = readOne(MoodleFile::essay(str_repeat('word ', 80), more: "<tags>{$tags}</tags>"));

    expect(mb_strlen($item->name))->toBeLessThanOrEqual(255)
        ->and($item->payload['tags'])->toHaveCount(10)
        ->and($item->notes[0])->toBe(['code' => 'tags_left_out', 'params' => ['names' => 't11, t12']])
        ->and(codes($item))->toBe(['tags_left_out', 'name_cut']);
});

it('names a question without a name after its text', function (): void {
    expect(readOne(MoodleFile::essay('', '<p>Name <b>both</b> laws</p>'))->name)->toBe('Name both laws')
        ->and(readOne(MoodleFile::question('matching', text: '<p>Match them</p>', name: ''))->name)->toBe('Match them');
});

it('keeps the image of an old file', function (): void {
    $item = readOne(MoodleFile::essay(more: '<image>pictures/dot.png</image><image_base64>'.MoodleFile::PNG.'</image_base64>'));

    expect($item->payload['files'])->toHaveCount(1)->and($item->payload['text'])->toContain('/files/'.$item->payload['files'][0]);
});

it('puts questions into the categories of the file', function (): void {
    $batch = MoodleFile::import($this->course, MoodleFile::xml(
        MoodleFile::category('$course$/top/Default for PHYS101'),
        MoodleFile::essay('One', 'One?'),
        MoodleFile::category('$course$/top/Default for PHYS101/Mechanics', '<info format="html"><text>About motion</text></info><idnumber>MECH</idnumber>'),
        MoodleFile::category('$course$/top/Default for PHYS101/Mechanics/Force//Mass'),
        MoodleFile::essay('Two', 'Two?'),
        MoodleFile::category('$course$/top/Default for PHYS101/Empty'),
    ));
    MoodleFile::confirm($batch);

    $categories = Category::query()->orderBy('id')->get();
    expect($categories->pluck('name')->slice(1)->values()->all())->toBe(['Mechanics', 'Force/Mass'])
        ->and($categories[2]->parent_id)->toBe($categories[1]->id)
        ->and(Question::query()->orderBy('id')->pluck('category_id')->all())->toBe([$categories[0]->id, $categories[2]->id]);
});

it('refuses files that could attack the server', function (string $xml): void {
    $batch = MoodleFile::import($this->course, $xml);

    expect($batch->status)->toBe(ImportStatus::Failed)
        ->and($batch->failure_code)->toBe(ImportFailure::UnsafeXml)
        ->and($batch->file_id === null || $batch->file_id !== '')->toBeTrue()
        ->and(ImportItem::query()->count())->toBe(0);
})->with([
    'a local file' => ['<?xml version="1.0"?><!DOCTYPE quiz [<!ENTITY x SYSTEM "file:///etc/passwd">]><quiz><question type="essay"><name><text>&x;</text></name></question></quiz>'],
    'an address' => ['<?xml version="1.0"?><!DOCTYPE quiz SYSTEM "http://127.0.0.1:1/x.dtd"><quiz></quiz>'],
    'a billion laughs' => ['<!DOCTYPE quiz [<!ENTITY a "ha"><!ENTITY b "&a;&a;&a;&a;&a;&a;&a;&a;"><!ENTITY c "&b;&b;&b;&b;&b;&b;&b;&b;">]><quiz><question type="essay">&c;</question></quiz>'],
    'after a comment' => ["<?xml version=\"1.0\"?>\n<!-- x -->\n<!DOCTYPE quiz><quiz></quiz>"],
]);

it('says what is wrong with the whole file', function (string $contents, ImportFailure $failure, ?string $detail = null): void {
    $batch = MoodleFile::import($this->course, $contents);

    expect($batch->status)->toBe(ImportStatus::Failed)->and($batch->failure_code)->toBe($failure)->and($batch->failure_detail)->toBe($detail)
        ->and(ImportItem::query()->count())->toBe(0)->and(ImportBatch::query()->sole()->id)->toBe($batch->id);
})->with([
    'cut off' => [fn (): string => mb_substr(MoodleFile::xml(MoodleFile::essay(), MoodleFile::essay()), 0, -60), ImportFailure::InvalidXml, '19'],
    'only a declaration' => ['<?xml version="1.0"?>', ImportFailure::InvalidXml, '1'],
    'an unknown entity' => ["<quiz>\n<question type=\"essay\"><name><text>&nope;</text></name></question></quiz>", ImportFailure::InvalidXml, '2'],
    'something else' => ['<?xml version="1.0"?><rss></rss>', ImportFailure::NotQuestions],
    'no questions' => [fn (): string => MoodleFile::xml(MoodleFile::category('$course$/top')), ImportFailure::NoQuestions],
    'an empty file' => ["\n \n", ImportFailure::NoQuestions],
    'a course backup' => ["\x1F\x8B\x08\x00", ImportFailure::Archive],
    'a zip' => ["PK\x03\x04abc", ImportFailure::Archive],
]);

it('stops at a file with too many questions', function (): void {
    $batch = MoodleFile::import($this->course, MoodleFile::xml(...array_fill(0, 5001, '<question type="x"></question>')));

    expect($batch->failure_code)->toBe(ImportFailure::TooManyQuestions)->and($batch->failure_detail)->toBe('5000')->and(ImportItem::query()->count())->toBe(0);
});
