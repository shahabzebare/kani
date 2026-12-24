<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;
use Modules\Courses\Enums\CourseRole;
use Modules\Files\Models\File;
use Modules\Questions\Models\ImportFile;
use Modules\Questions\Models\ImportItem;
use Tests\Support\Campus;
use Tests\Support\MoodleFile;

beforeEach(function (): void {
    Storage::fake('local');
    $this->course = Campus::course();
    $this->actingAs(Campus::member($this->course, CourseRole::Teacher));
});

/**
 * The text of a question after the import, and its notes.
 *
 * @return array{string, list<array{code: string, params: array<string, string>}>}
 */
function converted(string $html, string $files = ''): array
{
    $batch = MoodleFile::import(test()->course, MoodleFile::xml(MoodleFile::question('essay', text: $html, files: $files)));
    $item = ImportItem::query()->ofBatch($batch->id)->sole();

    return [$item->payload['text'] ?? '', $item->notes];
}

function embedded(string $name, string $base64 = MoodleFile::PNG, string $path = '/'): string
{
    return "<file name=\"{$name}\" path=\"{$path}\" encoding=\"base64\">{$base64}</file>";
}

it('keeps every word and drops only what the editor put around it', function (string $html, string $expected): void {
    expect(converted($html))->toBe([$expected, []]);
})->with([
    'a span' => ['<p><span style="font-size: 12pt">What is <span lang="ar">الجاذبية</span>?</span></p>', '<p>What is الجاذبية?</p>'],
    'divs' => ['<div class="x">One</div><div><p>Two</p></div>', '<p>One</p><p>Two</p>'],
    'a direction' => ['<div dir="rtl"><p>سڵاو</p><p dir="ltr">Hi</p></div>', '<p dir="rtl">سڵاو</p><p dir="ltr">Hi</p>'],
    'a direction of a renamed part' => ['<div dir="rtl">سڵاو</div>', '<p dir="rtl">سڵاو</p>'],
    'other headings' => ['<h1>A</h1><h5>B</h5><p><del>C</del></p>', '<h2>A</h2><h4>B</h4><p><s>C</s></p>'],
    'inside a paragraph' => ['<pre>a <figure>b</figure></pre>', '<pre>a b</pre>'],
    'a program' => ['<p onclick="steal()">Hi<script>steal()</script><style>p{}</style></p><p><a href="javascript:steal()">go</a></p>', '<p>Hi</p><p><a rel="noopener noreferrer">go</a></p>'],
    'an unknown element' => ['<p>H<blink>2</blink>O</p>', '<p>H2O</p>'],
]);

it('reads the other formats that Moodle writes', function (string $format, string $text, string $expected): void {
    $file = str_replace('<questiontext format="html">', "<questiontext format=\"{$format}\">", MoodleFile::xml(MoodleFile::essay(text: $text)));
    MoodleFile::import($this->course, $file);

    expect(mb_trim(ImportItem::query()->sole()->payload['text']))->toBe($expected);
})->with([
    ['moodle_auto_format', "One\ntwo\n\nThree", "<p>One<br />\ntwo</p><p>Three</p>"],
    ['moodle_auto_format', "<p>One</p>\n<ul><li>two</li></ul>", "<p>One</p>\n<ul><li>two</li></ul>"],
    ['plain_text', '1 < 2', '<p>1 &lt; 2</p>'],
    ['markdown', '**One**', '<p><strong>One</strong></p>'],
    ['unknown', '<p>One</p>', '<p>One</p>'],
]);

it('says when a formula comes in as plain text', function (string $html): void {
    expect(array_column(converted($html)[1], 'code'))->toBe(['formula']);
})->with(['<p>Solve \(x^2\)</p>', '<p>$$x^2$$</p>', '<p>Solve <math><mi>x</mi></math></p>']);

it('keeps each image once', function (): void {
    [$html, $notes] = converted(
        '<p><img src="@@PLUGINFILE@@/%D9%88%DB%8E%D9%86%D9%87%201.png?forcedownload=1" alt="A dot"><img src="@@PLUGINFILE@@/sub/b.png" alt=""><img src="data:image/png;base64,'.MoodleFile::PNG.'" alt=""></p>',
        embedded('وێنه 1.png').embedded('b.png', path: '/sub/'),
    );
    $file = File::query()->whereKey(ImportFile::query()->sole()->file_id)->sole();

    expect($notes)->toBe([])
        ->and($file->name)->toBe('وێنه 1.png')
        ->and(mb_substr_count($html, "/files/{$file->id}"))->toBe(3)
        ->and($html)->toContain('alt="A dot"');
});

it('says which images and files are missing', function (string $html, string $files, string $expected, array $notes): void {
    expect(converted($html, $files))->toEqual([$expected, $notes]);
})->with([
    'not in the file' => ['<p>Look: <img src="@@PLUGINFILE@@/a.png"></p>', '', '<p>Look: </p>', [['code' => 'image_missing', 'params' => ['name' => 'a.png']]]],
    'on the computer of the teacher' => ['<p>Look: <img src="file:///C:/a.png"></p>', '', '<p>Look: </p>', [['code' => 'image_missing', 'params' => ['name' => 'file:///C:/a.png']]]],
    'an SVG' => ['<p>Look: <img src="@@PLUGINFILE@@/a.svg"></p>', embedded('a.svg', base64_encode('<svg xmlns="http://www.w3.org/2000/svg" onload="x()"/>')), '<p>Look: </p>', [['code' => 'file_left_out', 'params' => ['name' => 'a.svg']]]],
    'a program with the name of an image' => ['<p>Look: <img src="@@PLUGINFILE@@/a.png"></p>', embedded('a.png', base64_encode('<?php echo 1;')), '<p>Look: </p>', [['code' => 'file_left_out', 'params' => ['name' => 'a.png']]]],
    'elsewhere' => ['<p>Look: <img src="https://example.com/a.png"></p>', '', '<p>Look: <a href="https://example.com/a.png" rel="noopener noreferrer">https://example.com/a.png</a></p>', [['code' => 'image_elsewhere', 'params' => ['address' => 'https://example.com/a.png']]]],
    'a video' => ['<p>Look: <iframe src="//www.youtube.com/embed/x"></iframe></p>', '', '<p>Look: <a href="https://www.youtube.com/embed/x" rel="noopener noreferrer">https://www.youtube.com/embed/x</a></p>', [['code' => 'media_left_out', 'params' => []]]],
    'a video in the file' => ['<p>Look: <video><source src="@@PLUGINFILE@@/a.mp4"></video></p>', '', '<p>Look: </p>', [['code' => 'media_left_out', 'params' => []]]],
    'a document' => ['<p>Read <a href="@@PLUGINFILE@@/a%20b.pdf">this</a></p>', '', '<p>Read this</p>', [['code' => 'file_left_out', 'params' => ['name' => 'a b.pdf']]]],
]);

it('leaves out an image that is too large', function (): void {
    [$html, $notes] = converted('<p>Look: <img src="@@PLUGINFILE@@/a.png"></p>', embedded('a.png', str_repeat('A', 7_400_000)));

    expect($html)->toBe('<p>Look: </p>')->and($notes)->toEqual([['code' => 'image_too_big', 'params' => ['name' => 'a.png', 'max' => '5 MB']]]);
});
