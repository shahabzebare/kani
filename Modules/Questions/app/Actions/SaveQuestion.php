<?php

declare(strict_types=1);

namespace Modules\Questions\Actions;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Core\Contracts\RichText;
use Modules\Questions\Data\QuestionFormData;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Enums\VersionSource;
use Modules\Questions\Enums\VersionStatus;
use Modules\Questions\Models\Category;
use Modules\Questions\Models\Question;
use Modules\Questions\Models\Version;
use Modules\Questions\Services\AnswerText;
use Modules\Questions\Services\QuestionFiles;
use Modules\Questions\Services\QuestionTypes;
use Modules\Questions\Services\ReadContent;

/**
 * Adds a question, or changes one.
 *
 * A change to a question that is ready or in use makes a new version, so nobody's exam changes under their hands. An
 * unused draft is changed in place.
 */
final readonly class SaveQuestion
{
    private const int NAME_LENGTH = 80;

    public function __construct(
        private RichText $richText,
        private ReadContent $readContent,
        private QuestionTypes $types,
        private AnswerText $text,
        private QuestionFiles $files,
        private TagQuestion $tagQuestion,
    ) {}

    /**
     * @return int the question's id
     */
    public function handle(int $bankId, QuestionKind $kind, QuestionFormData $form, int $userId, ?int $questionId = null): int
    {
        $content = $this->readContent->read($kind, $form->content);
        $texts = $this->types->of($kind)->texts($content);
        $text = $this->richText->clean($form->text, images: true)
            ?? throw ValidationException::withMessages(['text' => __('questions.text_empty')]);
        $feedback = $this->richText->clean($form->generalFeedback, images: true) ?? '';
        $plain = $this->plain($text);
        $name = $form->name ?? ($plain === '' ? __("questions.kind.{$kind->value}") : Str::limit($plain, self::NAME_LENGTH, '…'));

        $values = [
            'name' => $name,
            'text' => $text,
            'general_feedback' => $feedback,
            'default_mark' => $form->defaultMark,
            'content' => $content,
            'search_text' => $this->text->forSearch(implode(' ', [$name, $plain, ...array_map($this->plain(...), $texts)])),
        ];

        return DB::transaction(function () use ($bankId, $kind, $form, $userId, $questionId, $values, $texts): int {
            $category = Category::query()->inBank($bankId)->find($form->categoryId)
                ?? throw ValidationException::withMessages(['categoryId' => __('questions.category_gone')]);

            $question = $questionId === null
                ? Question::query()->create(['bank_id' => $bankId, 'category_id' => $category->id, 'type' => $kind, 'created_by' => $userId])
                : Question::query()->lockForUpdate()->findOrFail($questionId);

            $version = $this->write($question, $values, $form->status, $userId);

            $this->files->sync($question, $version->id, [$values['text'], $values['general_feedback'], ...$texts], $userId);
            $this->tagQuestion->handle($question, $form->tags);
            Question::query()->whereKey($question->id)->update(['category_id' => $category->id]);
            Question::query()->refreshVersions([$question->id]);

            return $question->id;
        });
    }

    /**
     * @param  array{name: string, text: string, general_feedback: string, default_mark: float, content: array<array-key, mixed>, search_text: string}  $values
     */
    private function write(Question $question, array $values, VersionStatus $status, int $userId): Version
    {
        $latest = Version::query()->ofQuestions([$question->id])->orderByDesc('version')->first();
        $source = $latest->source ?? VersionSource::Manual;

        $state = [
            'status' => $status,
            'status_changed_by' => $userId,
            'status_changed_at' => now(),
            ...($source === VersionSource::AiDraft && $status === VersionStatus::Ready ? ['approved_by' => $userId, 'approved_at' => now()] : []),
        ];

        if ($latest instanceof Version && ($this->isSame($latest, $values) || $this->isUnusedDraft($latest))) {
            $latest->update([...$values, ...$state]);

            return $latest;
        }

        return Version::query()->create([
            ...$values,
            ...$state,
            'question_id' => $question->id,
            'version' => ($latest->version ?? 0) + 1,
            'source' => $source,
            'created_by' => $userId,
        ]);
    }

    /**
     * @param  array{name: string, text: string, general_feedback: string, default_mark: float, content: array<array-key, mixed>, search_text: string}  $values
     */
    private function isSame(Version $version, array $values): bool
    {
        return $version->name === $values['name']
            && $version->text === $values['text']
            && $version->general_feedback === $values['general_feedback']
            && round($version->default_mark, 3) === round($values['default_mark'], 3)
            // Not "===": PostgreSQL keeps the keys of a document in its own order, and 1.0 comes back as 1.
            && $this->canonical($version->content) === $this->canonical($values['content']);
    }

    /**
     * @param  array<array-key, mixed>  $content
     */
    private function canonical(array $content): string
    {
        return json_encode(Arr::sortRecursive($content), JSON_THROW_ON_ERROR);
    }

    private function isUnusedDraft(Version $version): bool
    {
        return $version->status === VersionStatus::Draft && $version->first_used_at === null;
    }

    private function plain(string $html): string
    {
        return mb_trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', $html)))));
    }
}
