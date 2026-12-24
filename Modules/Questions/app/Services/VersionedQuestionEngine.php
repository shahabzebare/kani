<?php

declare(strict_types=1);

namespace Modules\Questions\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Modules\Questions\Contracts\QuestionEngine;
use Modules\Questions\Data\AnswerData;
use Modules\Questions\Data\AnswerKeyData;
use Modules\Questions\Data\MarkedAnswerData;
use Modules\Questions\Data\StudentQuestionData;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Models\Version;

/**
 * Relies on one rule of the database: a version that is part of an attempt never changes. That is why it may be cached,
 * and why a version that nobody was given yet is not.
 */
final readonly class VersionedQuestionEngine implements QuestionEngine
{
    private const int CACHE_SECONDS = 86400;

    public function __construct(private QuestionTypes $types) {}

    public function forStudents(array $versionIds): array
    {
        $keys = array_combine($versionIds, array_map(fn (int $id): string => "question:{$id}:student", $versionIds));
        $cached = $keys === [] ? [] : Cache::many(array_values($keys));
        $missing = array_keys(array_filter($keys, fn (string $key): bool => ! is_array($cached[$key] ?? null)));
        $fresh = [];

        foreach ($this->versions($missing) as $version) {
            $question = $this->types->of($version->question->type)->forStudents($version->id, $version->text, $version->content);
            $cached[$keys[$version->id]] = $question->toArray();

            if ($version->first_used_at !== null) {
                $fresh[$keys[$version->id]] = $cached[$keys[$version->id]];
            }
        }

        if ($fresh !== []) {
            Cache::putMany($fresh, self::CACHE_SECONDS);
        }

        $found = [];

        foreach ($keys as $id => $key) {
            if (is_array($cached[$key] ?? null)) {
                $found[$id] = StudentQuestionData::from($cached[$key]);
            }
        }

        return $found;
    }

    public function answerKeys(array $versionIds): array
    {
        $found = [];

        foreach ($this->versions($versionIds) as $version) {
            $key = $this->types->of($version->question->type)->answerKey($version->content);

            $found[$version->id] = new AnswerKeyData(
                versionId: $version->id,
                kind: $version->question->type,
                name: $version->name,
                correctOptions: $key['options'],
                acceptedTexts: $key['texts'],
                generalFeedback: $version->general_feedback === '' ? null : $version->general_feedback,
                graderInfo: $key['graderInfo'],
            );
        }

        return $found;
    }

    public function clean(QuestionKind $kind, array $optionIds, mixed $answer): ?array
    {
        if ($answer === null) {
            return null;
        }

        if (! is_array($answer)) {
            throw $this->invalid();
        }

        // PostgreSQL can't store this character, and one such answer would hold up those of everybody else.
        $answer = array_map(fn (mixed $value): mixed => is_string($value) ? str_replace("\0", '', $value) : $value, $answer);
        $clean = $this->types->of($kind)->clean($optionIds, $answer);

        return $clean === false ? throw $this->invalid() : $clean;
    }

    public function mark(array $answers): array
    {
        $versions = [];

        foreach ($this->versions(array_values(array_unique(array_map(fn (AnswerData $answer): int => $answer->versionId, $answers)))) as $version) {
            $versions[$version->id] = $version;
        }

        return array_map(function (AnswerData $answer) use ($versions): MarkedAnswerData {
            $version = $versions[$answer->versionId];

            return $answer->answer === null
                ? MarkedAnswerData::notAnswered()
                : $this->types->of($version->question->type)->mark($version->content, $answer->answer);
        }, $answers);
    }

    /**
     * @param  list<int>  $ids
     * @return list<Version>
     */
    private function versions(array $ids): array
    {
        return $ids === [] ? [] : array_values(Version::query()->whereKey($ids)->with('question')->get()->all());
    }

    private function invalid(): ValidationException
    {
        return ValidationException::withMessages(['answer' => __('questions.answer_invalid')]);
    }
}
