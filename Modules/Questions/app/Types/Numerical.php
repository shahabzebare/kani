<?php

declare(strict_types=1);

namespace Modules\Questions\Types;

use Illuminate\Validation\ValidationException;
use Modules\Core\Contracts\RichText;
use Modules\Questions\Data\AcceptedNumberData;
use Modules\Questions\Data\MarkedAnswerData;
use Modules\Questions\Data\NumericalContentData;
use Modules\Questions\Data\StudentQuestionData;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Services\AnswerNumber;

final readonly class Numerical implements QuestionType
{
    private const int LONGEST = 100;

    /** A plain decimal number. */
    private const string DECIMAL = '[+-]?\d{1,30}(\.\d{1,30})?';

    public function __construct(
        private AnswerNumber $number,
        private RichText $richText,
    ) {}

    public function kind(): QuestionKind
    {
        return QuestionKind::Numerical;
    }

    public function rules(): array
    {
        return [
            'answers' => ['required', 'array', 'list', 'max:20'],
            'answers.*.value' => ['required', 'string', 'regex:/^('.self::DECIMAL.'|\*)$/'],
            'answers.*.tolerance' => ['required', 'string', 'regex:/^\d{1,30}(\.\d{1,30})?$/'],
            'answers.*.fraction' => ['required', 'numeric', 'between:0,1'],
            'answers.*.feedback' => ['nullable', 'string', 'max:20000'],
            'units' => ['array', 'list', 'max:10'],
            'units.*.unit' => ['required', 'string', 'max:30', 'distinct', 'regex:/^[^\d\s,.+*-]/u'],
            // More than zero, because answers are divided by it.
            'units.*.multiplier' => ['required', 'string', 'regex:/^'.self::DECIMAL.'$/', 'gt:0'],
        ];
    }

    public function content(array $input): array
    {
        $content = NumericalContentData::from($input);

        $answers = array_map(fn (AcceptedNumberData $answer): AcceptedNumberData => new AcceptedNumberData(
            $answer->value,
            $answer->tolerance,
            round($answer->fraction, 7),
            $this->richText->clean($answer->feedback, images: true),
        ), $content->answers);

        if ($this->full($answers) === []) {
            throw ValidationException::withMessages(['content.answers' => __('questions.needs_right_answer')]);
        }

        return new NumericalContentData($answers, $content->units)->toArray();
    }

    public function texts(array $content): array
    {
        return array_map(fn (AcceptedNumberData $answer): string => $answer->feedback ?? '', NumericalContentData::from($content)->answers);
    }

    public function forStudents(int $versionId, string $text, array $content): StudentQuestionData
    {
        return new StudentQuestionData($versionId, $this->kind(), $text);
    }

    public function answerKey(array $content): array
    {
        $content = NumericalContentData::from($content);
        $unit = isset($content->units[0]) ? ' '.$content->units[0]->unit : '';

        return [
            'options' => [],
            'texts' => array_map(fn (AcceptedNumberData $answer): string => $answer->value.$unit.($answer->tolerance === '0' ? '' : " ± {$answer->tolerance}"), $this->full($content->answers)),
            'graderInfo' => null,
        ];
    }

    /**
     * Keeps text that isn't a number: the page warns the student, and what they typed must not disappear.
     */
    public function clean(array $optionIds, array $answer): array|false|null
    {
        $text = $answer['text'] ?? '';

        if (! is_string($text) || mb_strlen($text) > self::LONGEST) {
            return false;
        }

        return mb_trim($text) === '' ? null : ['text' => $text];
    }

    public function mark(array $content, array $answer): MarkedAnswerData
    {
        $content = NumericalContentData::from($content);
        $number = $this->number->read(is_string($answer['text'] ?? null) ? $answer['text'] : '', $content->units);

        foreach ($content->answers as $accepted) {
            if ($number === null) {
                break;
            }

            if ($accepted->value === '*' || $this->number->isWithin($number, $accepted->value, $accepted->tolerance)) {
                return MarkedAnswerData::of($accepted->fraction, [$accepted->feedback]);
            }
        }

        return MarkedAnswerData::of(0.0);
    }

    /**
     * @param  list<AcceptedNumberData>  $answers
     * @return list<AcceptedNumberData>
     */
    private function full(array $answers): array
    {
        return array_values(array_filter($answers, fn (AcceptedNumberData $answer): bool => $answer->fraction > 0.999999));
    }
}
