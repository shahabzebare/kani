<?php

declare(strict_types=1);

use Illuminate\Validation\ValidationException;
use Modules\Questions\Contracts\QuestionBank;
use Modules\Questions\Contracts\QuestionEngine;
use Modules\Questions\Data\AnswerData;
use Modules\Questions\Data\OptionData;
use Modules\Questions\Enums\AnswerResult;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Models\Question;
use Tests\Support\Campus;
use Tests\Support\Exam;

beforeEach(function (): void {
    $this->courseId = Campus::course()->id;
    $this->engine = resolve(QuestionEngine::class);
    $this->mark = function (QuestionKind $kind, ?array $answer, array $content = []): array {
        $version = Exam::question($this->courseId, $kind, $content)->latest_version_id;
        $marked = $this->engine->mark([new AnswerData($version, $answer)])[0];

        return [$marked->result, $marked->fraction];
    };
});

it('marks every type', function (QuestionKind $kind, ?array $answer, AnswerResult $result, ?float $fraction, array $content = []): void {
    expect(($this->mark)($kind, $answer, $content))->toBe([$result, $fraction]);
})->with([
    'right choice' => [QuestionKind::SingleChoice, ['choice' => 'right000'], AnswerResult::Correct, 1.0],
    'half right choice' => [QuestionKind::SingleChoice, ['choice' => 'half0000'], AnswerResult::Partial, 0.5],
    'choice that costs marks' => [QuestionKind::SingleChoice, ['choice' => 'wrong000'], AnswerResult::Incorrect, -0.25],
    'choice of nothing' => [QuestionKind::SingleChoice, null, AnswerResult::NotAnswered, 0.0],
    'choice that is gone' => [QuestionKind::SingleChoice, ['choice' => 'other000'], AnswerResult::NotAnswered, 0.0],
    'all right choices' => [QuestionKind::MultiChoice, ['choices' => ['right001', 'right002']], AnswerResult::Correct, 1.0],
    'one wrong among them' => [QuestionKind::MultiChoice, ['choices' => ['right001', 'right002', 'wrong001']], AnswerResult::Partial, 0.5],
    'never below zero' => [QuestionKind::MultiChoice, ['choices' => ['wrong001', 'wrong002']], AnswerResult::Incorrect, 0.0],
    'no choices' => [QuestionKind::MultiChoice, ['choices' => []], AnswerResult::NotAnswered, 0.0],
    'all or nothing, all' => [QuestionKind::MultiChoice, ['choices' => ['right001', 'right002']], AnswerResult::Correct, 1.0, ['scoring' => 'all_or_nothing']],
    'all or nothing, some' => [QuestionKind::MultiChoice, ['choices' => ['right001']], AnswerResult::Incorrect, 0.0, ['scoring' => 'all_or_nothing']],
    'true' => [QuestionKind::TrueFalse, ['choice' => 'true'], AnswerResult::Correct, 1.0],
    'false' => [QuestionKind::TrueFalse, ['choice' => 'false'], AnswerResult::Incorrect, 0.0],
    'other keyboard' => [QuestionKind::ShortAnswer, ['text' => 'اربيل'], AnswerResult::Correct, 1.0],
    'partly right text' => [QuestionKind::ShortAnswer, ['text' => 'erbil city'], AnswerResult::Partial, 0.5],
    'wrong text' => [QuestionKind::ShortAnswer, ['text' => 'Duhok'], AnswerResult::Incorrect, 0.0],
    'number' => [QuestionKind::Numerical, ['text' => '9.8'], AnswerResult::Correct, 1.0],
    'wrong number' => [QuestionKind::Numerical, ['text' => '10'], AnswerResult::Incorrect, 0.0],
    'not a number' => [QuestionKind::Numerical, ['text' => 'ten'], AnswerResult::Incorrect, 0.0],
    'any number' => [QuestionKind::Numerical, ['text' => '10'], AnswerResult::Correct, 1.0, ['answers' => [['value' => '*', 'tolerance' => '0', 'fraction' => 1]]]],
    'essay' => [QuestionKind::Essay, ['text' => 'Newton said…'], AnswerResult::NeedsGrading, null],
    'untouched essay' => [QuestionKind::Essay, ['text' => ' Dear reader '], AnswerResult::NotAnswered, 0.0],
]);

it('gives the feedback of the answer', function (): void {
    $choice = Exam::question($this->courseId)->latest_version_id;
    $trueFalse = Exam::question($this->courseId, QuestionKind::TrueFalse, ['feedbackFalse' => '<p>It is.</p>'])->latest_version_id;

    $this->expectsDatabaseQueryCount(2);
    $marked = $this->engine->mark([
        'a' => new AnswerData($choice, ['choice' => 'right000']),
        'b' => new AnswerData($choice, ['choice' => 'half0000']),
        'c' => new AnswerData($trueFalse, ['choice' => 'false']),
    ]);

    expect($marked['a']->feedback)->toBe(['<p>Yes.</p>'])
        ->and($marked['b']->feedback)->toBe([])
        ->and($marked['c']->feedback)->toBe(['<p>It is.</p>']);
});

it('cleans what browsers send', function (QuestionKind $kind, mixed $sent, ?array $stored): void {
    expect($this->engine->clean($kind, ['a', 'b', 'c'], $sent))->toBe($stored);
})->with([
    [QuestionKind::SingleChoice, ['choice' => 'a', 'extra' => 1], ['choice' => 'a']],
    [QuestionKind::SingleChoice, ['choice' => null], null],
    [QuestionKind::SingleChoice, null, null],
    [QuestionKind::MultiChoice, ['choices' => ['c', 'a']], ['choices' => ['a', 'c']]],
    [QuestionKind::MultiChoice, ['choices' => []], null],
    [QuestionKind::TrueFalse, ['choice' => 'true'], ['choice' => 'true']],
    [QuestionKind::TrueFalse, [], null],
    [QuestionKind::ShortAnswer, ['text' => ' 0 '], ['text' => ' 0 ']],
    'only invisible characters' => [QuestionKind::ShortAnswer, ['text' => " \u{200C}\u{200F}"], null],
    [QuestionKind::Numerical, ['text' => 'ten'], ['text' => 'ten']],
    [QuestionKind::Numerical, ['text' => ' '], null],
    [QuestionKind::Essay, ['text' => "One\nTwo"], ['text' => "One\nTwo"]],
    [QuestionKind::Essay, ['text' => "\n"], null],
    'a character that PostgreSQL refuses' => [QuestionKind::Essay, ['text' => "One\0"], ['text' => 'One']],
]);

it('refuses what cannot be an answer', function (QuestionKind $kind, mixed $sent): void {
    $this->engine->clean($kind, ['a', 'b'], $sent);
})->with([
    [QuestionKind::SingleChoice, 'a'],
    [QuestionKind::SingleChoice, ['choice' => 'z']],
    [QuestionKind::SingleChoice, ['choice' => ['a']]],
    [QuestionKind::MultiChoice, ['choices' => ['a', 'z']]],
    [QuestionKind::MultiChoice, ['choices' => 'a']],
    [QuestionKind::TrueFalse, ['choice' => 'maybe']],
    [QuestionKind::ShortAnswer, ['text' => ['x']]],
    [QuestionKind::ShortAnswer, ['text' => str_repeat('x', 501)]],
    [QuestionKind::Numerical, ['text' => str_repeat('1', 101)]],
    [QuestionKind::Essay, ['text' => str_repeat('x', 50_001)]],
])->throws(ValidationException::class);

it('never sends students the answer', function (QuestionKind $kind, array $content): void {
    $version = Exam::question($this->courseId, $kind, $content, ['name' => 'Secret name', 'generalFeedback' => '<p>Secret reason</p>'])->latest_version_id;
    $sent = json_encode($this->engine->forStudents([$version])[$version], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

    expect($sent)->not->toContain('fraction', 'feedback', 'Feedback', 'correct', 'Secret', 'graderInfo', 'Yes.', 'أربيل', '9.81"', 'both laws');
})->with([
    [QuestionKind::SingleChoice, []],
    [QuestionKind::MultiChoice, []],
    [QuestionKind::TrueFalse, ['feedbackTrue' => 'Secret']],
    [QuestionKind::ShortAnswer, []],
    [QuestionKind::Numerical, ['units' => [['unit' => 'm', 'multiplier' => '1']]]],
    [QuestionKind::Essay, []],
]);

it('sends a full exam hall the same cached questions', function (): void {
    $version = Exam::question($this->courseId, QuestionKind::Essay)->latest_version_id;
    resolve(QuestionBank::class)->markUsed([$version]);

    $this->expectsDatabaseQueryCount(2);
    $this->engine->forStudents([$version]);
    $question = $this->engine->forStudents([$version]);

    expect(array_keys($question))->toBe([$version])
        ->and($question[$version]->maxWords)->toBe(300)
        ->and($question[$version]->template)->toBe('Dear reader')
        ->and($this->engine->forStudents([]))->toBe([]);
});

it('knows the right answers', function (QuestionKind $kind, array $options, array $texts, array $content = []): void {
    $version = Exam::question($this->courseId, $kind, $content)->latest_version_id;
    $key = $this->engine->answerKeys([$version])[$version];

    expect($key->correctOptions)->toBe($options)->and($key->acceptedTexts)->toBe($texts)->and($key->kind)->toBe($kind);
})->with([
    [QuestionKind::SingleChoice, ['right000'], []],
    [QuestionKind::MultiChoice, ['right001', 'right002'], []],
    [QuestionKind::TrueFalse, ['false'], [], ['correct' => false]],
    [QuestionKind::ShortAnswer, [], ['5* hotel'], ['answers' => [['text' => '5\* hotel', 'fraction' => 1]]]],
    [QuestionKind::Numerical, [], ['9.81 m/s² ± 0.05'], ['units' => [['unit' => 'm/s²', 'multiplier' => '1']]]],
    [QuestionKind::Numerical, [], ['4'], ['answers' => [['value' => '4', 'tolerance' => '0', 'fraction' => 1]]]],
    [QuestionKind::Essay, [], []],
]);

it('lets only multiple options change places', function (): void {
    $version = Exam::question($this->courseId, content: ['shuffle' => true])->latest_version_id;
    $question = $this->engine->forStudents([$version])[$version];

    expect($question->canShuffle)->toBeTrue()
        ->and(array_map(fn (OptionData $option): string => $option->id, $question->options))->toBe(['right000', 'half0000', 'wrong000']);
});

it('refuses a question that cannot be marked', function (QuestionKind $kind, array $content, string $field): void {
    expect(fn (): Question => Exam::question($this->courseId, $kind, $content))->toThrow(function (ValidationException $exception) use ($field): void {
        expect($exception->errors())->toHaveKey($field);
    });
})->with([
    'one choice' => [QuestionKind::SingleChoice, ['choices' => [['text' => 'A', 'fraction' => 1]]], 'content.choices'],
    'no right choice' => [QuestionKind::SingleChoice, ['choices' => [['text' => 'A', 'fraction' => 0.5], ['text' => 'B', 'fraction' => 0]]], 'content.choices'],
    'choice of markup only' => [QuestionKind::SingleChoice, ['choices' => [['text' => 'A', 'fraction' => 1], ['text' => '<p></p>', 'fraction' => 0]]], 'content.choices.1.text'],
    'shares of 80%' => [QuestionKind::MultiChoice, ['choices' => [['text' => 'A', 'fraction' => 0.4], ['text' => 'B', 'fraction' => 0.4]]], 'content.choices'],
    'nothing right' => [QuestionKind::MultiChoice, ['scoring' => 'all_or_nothing', 'choices' => [['text' => 'A', 'fraction' => 0], ['text' => 'B', 'fraction' => 0]]], 'content.choices'],
    'no full answer' => [QuestionKind::ShortAnswer, ['answers' => [['text' => 'A', 'fraction' => 0.5]]], 'content.answers'],
    'no full number' => [QuestionKind::Numerical, ['answers' => [['value' => '1', 'tolerance' => '0', 'fraction' => 0.5]]], 'content.answers'],
    'number in words' => [QuestionKind::Numerical, ['answers' => [['value' => 'one', 'tolerance' => '0', 'fraction' => 1]]], 'content.answers.0.value'],
    'unit of nothing' => [QuestionKind::Numerical, ['units' => [['unit' => 'm', 'multiplier' => '0']]], 'content.units.0.multiplier'],
    'word limits the wrong way round' => [QuestionKind::Essay, ['minWords' => 500], 'content.maxWords'],
]);

it('accepts thirds and gives new choices an id', function (): void {
    $third = ['text' => 'A', 'fraction' => 0.3333];
    $question = Exam::question($this->courseId, QuestionKind::MultiChoice, ['choices' => [$third, $third, $third, ['id' => null, 'text' => 'B', 'fraction' => 0]]]);
    $ids = array_column($question->latest->content['choices'], 'id');

    expect($ids)->toHaveCount(4)->each->toMatch('/^[a-z0-9]{8}$/')->and(array_unique($ids))->toHaveCount(4);
});
