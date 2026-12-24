<?php

declare(strict_types=1);

namespace Modules\Questions\Import;

use Modules\Questions\Enums\ImportNote;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Enums\TextFormat;

/**
 * Reads one <question> of a Moodle XML file. What is missing gets the value Moodle would give it.
 */
final readonly class MoodleXmlQuestion
{
    private const int MOST_TAGS = 10;

    private const int LONGEST_TAG = 50;

    public function __construct(private SourceNumber $numbers) {}

    public function read(XmlElement $question): SourceCategory|SourceQuestion
    {
        $type = $question->attribute('type');

        if ($type === 'category') {
            return SourceCategory::at($question->child('category')?->value('text') ?? '', $this->source($question->child('info')), $question->value('idnumber'));
        }

        $notes = new Notes;
        [$kind, $content] = match ($type) {
            'multichoice' => $this->choice($question),
            'truefalse' => $this->trueFalse($question, $notes),
            'shortanswer' => $this->shortAnswer($question),
            'numerical' => $this->numerical($question, $notes),
            'essay' => $this->essay($question, $notes),
            default => [null, []],
        };

        if ($kind === null) {
            $notes->add(match ($type) {
                'description' => ImportNote::UnsupportedDescription,
                'random' => ImportNote::UnsupportedRandom,
                default => ImportNote::Unsupported,
            });
        } else {
            $this->noteWhatIsLeftOut($question, $notes);
        }

        $mark = $question->value('defaultgrade') ?? '1';

        return new SourceQuestion(
            line: $question->line(),
            type: $type,
            kind: $kind,
            name: $question->child('name')?->value('text'),
            text: $this->text($question),
            notes: $notes,
            content: $content,
            feedback: $this->source($question->child('generalfeedback')),
            mark: is_numeric($mark) ? round((float) $mark, 3) : $mark,
            isDraft: $question->flag('hidden', false),
            idNumber: $question->value('idnumber'),
            tags: $this->tags($question, $notes),
        );
    }

    private function noteWhatIsLeftOut(XmlElement $question, Notes $notes): void
    {
        foreach (['correctfeedback', 'partiallycorrectfeedback', 'incorrectfeedback'] as $name) {
            if ($question->child($name)?->value('text') !== null) {
                $notes->add(ImportNote::OverallFeedback);
            }
        }

        if (array_any($question->children('hint'), fn (XmlElement $hint): bool => $hint->value('text') !== null)) {
            $notes->add(ImportNote::Hints);
        }

        if ($question->flag('hidden', false)) {
            $notes->add(ImportNote::Hidden);
        }
    }

    /**
     * @return array{QuestionKind, array<string, mixed>}
     */
    private function choice(XmlElement $question): array
    {
        return [$question->flag('single', true) ? QuestionKind::SingleChoice : QuestionKind::MultiChoice, [
            'shuffle' => $question->flag('shuffleanswers', false),
            'choices' => array_map(fn (XmlElement $answer): array => [
                'text' => $this->source($answer),
                'fraction' => $this->numbers->share($answer->attribute('fraction')),
                'feedback' => $this->source($answer->child('feedback')),
            ], $question->children('answer')),
        ]];
    }

    /**
     * @return array{QuestionKind, array<string, mixed>}
     */
    private function trueFalse(XmlElement $question, Notes $notes): array
    {
        $answers = $question->children('answer');
        $named = [];

        foreach ($answers as $answer) {
            $named[mb_strtolower($answer->value('text') ?? '')] = $answer;
        }

        // Very old files have these words in the language of the teacher, always true before false.
        if (! isset($named['true'], $named['false']) && count($answers) === 2) {
            $named = ['true' => $answers[0], 'false' => $answers[1]];
            $notes->add(ImportNote::TrueFalseGuessed);
        }

        return [QuestionKind::TrueFalse, isset($named['true'], $named['false']) ? [
            'correct' => (float) $named['true']->attribute('fraction') > (float) $named['false']->attribute('fraction'),
            'feedbackTrue' => $this->source($named['true']->child('feedback')),
            'feedbackFalse' => $this->source($named['false']->child('feedback')),
        ] : []];
    }

    /**
     * @return array{QuestionKind, array<string, mixed>}
     */
    private function shortAnswer(XmlElement $question): array
    {
        return [QuestionKind::ShortAnswer, [
            'caseSensitive' => $question->flag('usecase', false),
            'answers' => array_map(fn (XmlElement $answer): array => [
                'text' => $answer->value('text') ?? '',
                'fraction' => $this->numbers->share($answer->attribute('fraction')),
                'feedback' => $this->source($answer->child('feedback')),
            ], $question->children('answer')),
        ]];
    }

    /**
     * @return array{QuestionKind, array<string, mixed>}
     */
    private function numerical(XmlElement $question, Notes $notes): array
    {
        $units = array_map(fn (XmlElement $unit): array => [
            'unit' => $unit->value('unit_name') ?? '',
            'multiplier' => $this->numbers->decimal($unit->value('multiplier') ?? '1'),
        ], $question->child('units')?->children('unit') ?? []);
        // Kani measures every unit against the first one.
        usort($units, fn (array $a, array $b): int => ($b['multiplier'] === '1') <=> ($a['multiplier'] === '1'));

        if ($units !== [] && $question->number('unitgradingtype') !== 0) {
            $notes->add(ImportNote::UnitPenalty);
        }

        if ($units !== [] && $question->flag('unitsleft', false)) {
            $notes->add(ImportNote::UnitBefore);
        }

        return [QuestionKind::Numerical, [
            'units' => $units,
            'answers' => array_map(fn (XmlElement $answer): array => [
                'value' => $this->numbers->decimal($answer->value('text') ?? ''),
                'tolerance' => mb_ltrim($this->numbers->decimal($answer->value('tolerance') ?? '0'), '-'),
                'fraction' => $this->numbers->share($answer->attribute('fraction')),
                'feedback' => $this->source($answer->child('feedback')),
            ], $question->children('answer')),
        ]];
    }

    /**
     * @return array{QuestionKind, array<string, mixed>}
     */
    private function essay(XmlElement $question, Notes $notes): array
    {
        if ($question->number('attachments') !== 0 || in_array($question->value('responseformat'), ['noinline', 'editorfilepicker'], true)) {
            $notes->add(ImportNote::EssayFiles);
        }

        $template = $question->child('responsetemplate')?->value('text');

        return [QuestionKind::Essay, [
            'minWords' => $question->number('minwordlimit') ?: null,
            'maxWords' => $question->number('maxwordlimit') ?: null,
            'lines' => max(2, min(40, $question->number('responsefieldlines') ?: 10)),
            'template' => $template === null ? null : mb_trim(html_entity_decode(strip_tags((string) preg_replace('~<br\s*/?>|</p>~i', "\n", $template)))),
            'graderInfo' => $this->source($question->child('graderinfo')),
        ]];
    }

    private function source(?XmlElement $element): ?SourceText
    {
        if (! $element instanceof XmlElement) {
            return null;
        }

        $files = [];

        foreach ($element->children('file') as $file) {
            $folder = mb_trim($file->attribute('path'), '/');
            $files[(string) normalizer_normalize(($folder === '' ? '' : "{$folder}/").$file->attribute('name'))] = $file->raw();
        }

        return new SourceText($element->child('text')?->text() ?? '', TextFormat::named($element->attribute('format'), TextFormat::Html), $files);
    }

    /**
     * Files from before Moodle 2 have one image beside the text.
     */
    private function text(XmlElement $question): SourceText
    {
        $text = $this->source($question->child('questiontext')) ?? new SourceText('');
        $image = $question->child('image_base64');

        if (! $image instanceof XmlElement) {
            return $text;
        }

        $name = basename($question->value('image') ?? 'image');

        return new SourceText(
            $text->text.'<p><img src="@@PLUGINFILE@@/'.rawurlencode($name).'" alt=""></p>',
            $text->format,
            [...$text->files, $name => $image->raw()],
        );
    }

    /**
     * @return list<string>
     */
    private function tags(XmlElement $question, Notes $notes): array
    {
        $tags = array_map(
            fn (XmlElement $tag): string => SourceName::clean($tag->value('text') ?? ''),
            [...$question->child('tags')?->children('tag') ?? [], ...$question->child('coursetags')?->children('tag') ?? []],
        );
        $tags = array_values(array_unique(array_filter($tags, fn (string $tag): bool => $tag !== '')));

        $kept = array_slice(array_filter($tags, fn (string $tag): bool => mb_strlen($tag) <= self::LONGEST_TAG), 0, self::MOST_TAGS);

        if (count($kept) < count($tags)) {
            $notes->add(ImportNote::TagsLeftOut, ['names' => implode(', ', array_diff($tags, $kept))]);
        }

        return $kept;
    }
}
