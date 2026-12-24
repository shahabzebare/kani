<?php

declare(strict_types=1);

namespace Modules\Questions\Import;

use Modules\Questions\Enums\ImportNote;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Enums\TextFormat;

/**
 * Reads one question in the GIFT format. The type isn't written down: it follows from what stands between the braces.
 */
final readonly class GiftQuestion
{
    /** An escaped sign becomes a character that no text has, so it doesn't count as syntax. */
    private const array ESCAPED = [
        '\\\\' => "\u{FDD0}", '\\:' => "\u{FDD1}", '\\#' => "\u{FDD2}", '\\=' => "\u{FDD3}", '\\{' => "\u{FDD4}",
        '\\}' => "\u{FDD5}", '\\~' => "\u{FDD6}", '\\n' => "\u{FDD7}",
    ];

    private const array MEANT = [
        "\u{FDD0}" => '\\', "\u{FDD1}" => ':', "\u{FDD2}" => '#', "\u{FDD3}" => '=', "\u{FDD4}" => '{',
        "\u{FDD5}" => '}', "\u{FDD6}" => '~', "\u{FDD7}" => "\n",
    ];

    public function __construct(private SourceNumber $numbers) {}

    /**
     * @param  string  $comments  the comment lines before or inside the question, which may hold an id and tags
     */
    public function read(string $block, int $line, string $comments): SourceQuestion
    {
        $text = strtr(mb_trim(strtr($block, array_fill_keys(array_keys(self::MEANT), ''))), self::ESCAPED);
        $name = null;

        if (preg_match('/^::(.*?)::(.*)$/s', $text, $found) === 1) {
            [, $name, $text] = $found;
        }

        [$format, $text] = $this->format($text, TextFormat::Lines);
        $notes = new Notes;
        // One pair of braces holds the answers. A formula has to escape its own, or Moodle takes them for answers.
        $braces = (string) preg_replace('/[^{}]/', '', $text);

        if ($braces !== '{}') {
            $notes->add($braces === '' ? ImportNote::UnsupportedDescription : ImportNote::Braces);

            return new SourceQuestion($line, 'description', null, $this->name($name), new SourceText($this->meant($text), $format), $notes, isBroken: $braces !== '');
        }

        [$before, $rest] = explode('{', $text, 2);
        [$answers, $after] = explode('}', $rest, 2);
        [$answers, $feedback] = $this->generalFeedback($answers);
        [$type, $kind, $content] = $this->answers($answers, $format, $notes);

        if ($kind === null) {
            $notes->add(ImportNote::Unsupported);
        }

        preg_match('/\[id:([^\x00-\x1F\]]+)\]/', $comments, $id);
        preg_match_all('/\[tag:([^\x00-\x1F<>`\]]+)\]/', $comments, $tags);

        return new SourceQuestion(
            line: $line,
            type: $type,
            kind: $kind,
            name: $this->name($name),
            text: new SourceText($this->meant(mb_trim($after) === '' ? $before : "{$before}_____{$after}"), $format),
            notes: $notes,
            content: $content,
            feedback: $feedback === null ? null : $this->text($feedback, $format),
            idNumber: isset($id[1]) ? mb_trim($id[1]) : null,
            tags: array_slice(array_values(array_unique(array_map(fn (string $tag): string => mb_substr(SourceName::clean($tag), 0, 50), $tags[1]))), 0, 10),
        );
    }

    /**
     * @return array{string, QuestionKind|null, array<string, mixed>}
     */
    private function answers(string $answers, TextFormat $format, Notes $notes): array
    {
        $answers = mb_trim($answers);
        $word = mb_trim(explode('#', $answers)[0]);
        $isTrue = in_array(mb_strtoupper($word), ['T', 'TRUE'], true);

        if ($answers === '') {
            return ['essay', QuestionKind::Essay, ['lines' => 10]];
        }

        if ($answers[0] === '#') {
            return ['numerical', QuestionKind::Numerical, ['answers' => $this->numbers(mb_substr($answers, 1), $format)]];
        }

        if (str_contains($answers, '~')) {
            return ['multichoice', str_contains($answers, '=') ? QuestionKind::SingleChoice : QuestionKind::MultiChoice, [
                'shuffle' => true,
                'choices' => $this->choices($answers, $format),
            ]];
        }

        if (str_contains($answers, '=') && str_contains($answers, '->')) {
            return ['match', null, []];
        }

        if ($isTrue || in_array(mb_strtoupper($word), ['F', 'FALSE'], true)) {
            // Moodle reads these words only in capitals, and makes a short answer of the others.
            if ($word !== mb_strtoupper($word)) {
                $notes->add(ImportNote::ReadAsTrueFalse);
            }

            [, $wrong, $right] = [...explode('#', $answers, 3), '', ''];

            return ['truefalse', QuestionKind::TrueFalse, [
                'correct' => $isTrue,
                'feedbackTrue' => $this->text($isTrue ? $right : $wrong, $format),
                'feedbackFalse' => $this->text($isTrue ? $wrong : $right, $format),
            ]];
        }

        return ['shortanswer', QuestionKind::ShortAnswer, ['answers' => array_map(fn (array $answer): array => [
            'text' => $this->meant($answer['text']),
            'fraction' => $answer['share'] ?? 1.0,
            'feedback' => $answer['feedback'],
        ], $this->split($answers, '=', $format))]];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function choices(string $answers, TextFormat $format): array
    {
        return array_map(fn (array $answer): array => [
            'text' => $this->text($answer['text'], $format),
            'fraction' => $answer['share'] ?? ($answer['sign'] === '=' ? 1.0 : 0.0),
            'feedback' => $answer['feedback'],
        ], $this->split($answers, '~=', $format));
    }

    /**
     * "3.14", "3.14:0.01" or "3..4".
     *
     * @return list<array<string, mixed>>
     */
    private function numbers(string $answers, TextFormat $format): array
    {
        return array_map(function (array $answer): array {
            [$value, $tolerance] = [...explode(':', $answer['text'], 2), '0'];

            if (preg_match('/^(.+?)\.\.(.+)$/s', $answer['text'], $range) === 1) {
                [$low, $high] = [$this->numbers->decimal($range[1]), $this->numbers->decimal($range[2])];

                if (is_numeric($low) && is_numeric($high)) {
                    $value = bcdiv(bcadd($low, $high, 30), '2', 30);
                    $tolerance = bcsub($high, $value, 30);
                }
            }

            return [
                'value' => $this->numbers->decimal($value),
                'tolerance' => $this->numbers->decimal($tolerance),
                'fraction' => $answer['share'] ?? 1.0,
                'feedback' => $answer['feedback'],
            ];
        }, $this->split($answers, '=', $format));
    }

    /**
     * Cuts answers apart before each of these signs, and each answer into its share, its text and its feedback.
     *
     * @return list<array{sign: string, share: float|string|null, text: string, feedback: SourceText|null}>
     */
    private function split(string $answers, string $signs, TextFormat $format): array
    {
        $found = [];

        foreach ((array) preg_split("/(?=[{$signs}])/", $answers) as $part) {
            $part = mb_trim((string) $part);
            $sign = $part !== '' && str_contains($signs, $part[0]) ? $part[0] : '';
            $rest = mb_trim(mb_substr($part, mb_strlen($sign)));
            $share = null;

            if (preg_match('/^[%٪]\s*([+\-−]?[\p{Nd}.٫]+)\s*[%٪](.*)$/su', $rest, $weight) === 1) {
                $share = $this->numbers->share($weight[1]);
                $rest = $weight[2];
            }

            [$text, $feedback] = [...explode('#', $rest, 2), ''];

            if ($rest !== '') {
                $found[] = ['sign' => $sign, 'share' => $share, 'text' => mb_trim($text), 'feedback' => $this->text($feedback, $format)];
            }
        }

        return $found;
    }

    /**
     * @return array{string, string|null}
     */
    private function generalFeedback(string $answers): array
    {
        $at = mb_strrpos($answers, '####');

        return $at === false ? [$answers, null] : [mb_substr($answers, 0, $at), mb_substr($answers, $at + 4)];
    }

    /**
     * @return array{TextFormat, string}
     */
    private function format(string $text, TextFormat $default): array
    {
        $text = mb_trim($text);

        return preg_match('/^\[(html|moodle|plain|markdown)\](.*)$/s', $text, $found) === 1
            ? [TextFormat::named($found[1], $default), mb_trim($found[2])]
            : [$default, $text];
    }

    private function text(string $text, TextFormat $default): SourceText
    {
        [$format, $text] = $this->format($text, $default);

        return new SourceText($this->meant($text), $format);
    }

    private function name(?string $name): ?string
    {
        $name = SourceName::clean($this->meant($name ?? ''));

        return $name === '' ? null : $name;
    }

    private function meant(string $text): string
    {
        return strtr($text, self::MEANT);
    }
}
