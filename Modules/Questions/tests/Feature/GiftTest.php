<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;
use Modules\Courses\Enums\CourseRole;
use Modules\Questions\Enums\ImportFailure;
use Modules\Questions\Enums\ImportFormat;
use Modules\Questions\Enums\ImportItemStatus;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Models\ImportItem;
use Tests\Support\Campus;
use Tests\Support\MoodleFile;

beforeEach(function (): void {
    Storage::fake('local');
    $this->course = Campus::course();
    $this->actingAs(Campus::member($this->course, CourseRole::Teacher));
});

/**
 * @return list<ImportItem>
 */
function gift(string $text): array
{
    $batch = MoodleFile::import(test()->course, $text, 'questions.gift');

    expect($batch->format)->toBe(ImportFormat::Gift);

    return array_values(ImportItem::query()->ofBatch($batch->id)->orderBy('position')->get()->all());
}

it('knows the type of each question from its answers', function (string $text, ?QuestionKind $kind, ImportItemStatus $status, array $content, array $notes = []): void {
    [$item] = gift($text);

    expect(array_column($item->notes, 'code'))->toBe($notes, json_encode($item->notes))
        ->and($item->type)->toBe($kind)
        ->and($item->status)->toBe($status)
        ->and($item->payload['content'] ?? [])->toMatchArray($content);
})->with([
    'essay' => ['Explain the first law. {}', QuestionKind::Essay, ImportItemStatus::Ok, []],
    'true' => ['The Earth is round.{T#No, look again.#Yes.}', QuestionKind::TrueFalse, ImportItemStatus::Ok, ['correct' => true, 'feedbackTrue' => '<p>Yes.</p>', 'feedbackFalse' => '<p>No, look again.</p>']],
    'false' => ['The Earth is flat.{FALSE}', QuestionKind::TrueFalse, ImportItemStatus::Ok, ['correct' => false]],
    'true in small letters' => ['The Earth is round.{true}', QuestionKind::TrueFalse, ImportItemStatus::Ok, ['correct' => true], ['read_as_true_false']],
    'number' => ['What is pi?{#3.14:0.01}', QuestionKind::Numerical, ImportItemStatus::Ok, []],
    'short answer' => ['Capital?{=Erbil =%50%Hawler#Old name}', QuestionKind::ShortAnswer, ImportItemStatus::Ok, []],
    'one answer without a sign' => ['Two and two?{four}', QuestionKind::ShortAnswer, ImportItemStatus::Ok, []],
    'matching' => ['Match. {=Iraq -> Baghdad =Iran -> Tehran =Syria -> Damascus}', null, ImportItemStatus::Unsupported, [], ['unsupported']],
    'text only' => ['Read this first.', null, ImportItemStatus::Unsupported, [], ['unsupported_description']],
    'two pairs of braces' => ['Solve {x} for {=1}', null, ImportItemStatus::Error, [], ['braces']],
    'an open brace' => ['Solve {=1', null, ImportItemStatus::Error, [], ['braces']],
    'no right answer' => ['Pick {~a ~b}', QuestionKind::MultiChoice, ImportItemStatus::Error, [], ['invalid']],
]);

it('reads a full file', function (): void {
    $items = gift(<<<'GIFT'
        // question: 1  name: Grant [id:G-1] [tag:history] [tag:week 2]
        $CATEGORY: $course$/History

        ::Grant's tomb::Who is buried in [moodle]Grant's tomb\: the big one?{
          =Grant#Right!
          // a note for teachers
          ~%-25%No one
          ~Grant's father####Built in 1897.
        }

        Which two are cities?{~%50%Erbil ~%50%Duhok ~%-100%Zab}

        The {=sun ~moon} rises in the east.
        $CATEGORY: $course$/Maths
        [html]<b>Pick</b> a number{#1..3 =%50%5:0 }

        ::Braces::Solve \{x\} \= 1\nthen{=\~1}
        GIFT);

    expect($items)->toHaveCount(5)
        ->and(array_map(fn (ImportItem $item): string => $item->status->value, $items))->toBe(['ok', 'ok', 'ok', 'ok', 'ok'])
        ->and($items[0]->name)->toBe("Grant's tomb")
        ->and($items[0]->line)->toBe(4)
        ->and($items[0]->payload)->toMatchArray(['idnumber' => 'G-1', 'tags' => ['history', 'week 2'], 'general_feedback' => '<p>Built in 1897.</p>'])
        ->and(array_column($items[0]->payload['content']['choices'], 'fraction'))->toEqual([1, -0.25, 0])
        ->and($items[1]->type)->toBe(QuestionKind::MultiChoice)
        ->and($items[2]->payload['text'])->toBe('<p>The _____ rises in the east.</p>')
        ->and($items[2]->import_category_id)->not->toBe($items[3]->import_category_id)
        ->and($items[3]->payload['text'])->toBe('<b>Pick</b> a number')
        ->and($items[3]->payload['content']['answers'])->toHaveCount(2)
        ->and($items[3]->payload['content']['answers'][0])->toMatchArray(['value' => '2', 'tolerance' => '1'])
        ->and($items[4]->payload['text'])->toBe("<p>Solve {x} &#61; 1<br />\nthen</p>")
        ->and($items[4]->payload['content']['answers'][0]['text'])->toBe('~1');
});

it('keeps signs in plain text that look like HTML', function (): void {
    [$plain, $lines, $markdown] = gift("[plain]Is <b> bold?{T}\n\nIs 2 < 3 and <i>true</i>?{T}\n\n[markdown]Is **this** bold?{T}");

    expect($plain->payload['text'])->toBe('<p>Is &lt;b&gt; bold?</p>')
        ->and($lines->payload['text'])->toBe('<p>Is 2 &lt; 3 and <i>true</i>?</p>')
        ->and($markdown->payload['text'])->toContain('<strong>this</strong>');
});

it('refuses a file that is far too large to be text', function (): void {
    $batch = MoodleFile::import($this->course, str_repeat("Is it?{T}\n\n", 500_000), 'big.txt');

    expect($batch->failure_code)->toBe(ImportFailure::TooBig)->and($batch->failure_detail)->toBe('5 MB');
});
