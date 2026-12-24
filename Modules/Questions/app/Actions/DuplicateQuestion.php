<?php

declare(strict_types=1);

namespace Modules\Questions\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Questions\Enums\VersionSource;
use Modules\Questions\Enums\VersionStatus;
use Modules\Questions\Models\Question;
use Modules\Questions\Models\Version;
use Modules\Questions\Services\AnswerText;
use Modules\Questions\Services\QuestionFiles;

/**
 * Makes a new question from the newest version of another.
 */
final readonly class DuplicateQuestion
{
    public function __construct(
        private QuestionFiles $files,
        private AnswerText $text,
    ) {}

    public function handle(Question $question, int $userId): int
    {
        return DB::transaction(function () use ($question, $userId): int {
            $from = $question->latest;
            $name = Str::limit($from->name, 240, '').' '.__('questions.copy_suffix');
            // An AI draft that nobody approved stays one in its copy.
            $isUnapproved = $from->source === VersionSource::AiDraft && $from->approved_at === null;

            $copy = Question::query()->create([
                'bank_id' => $question->bank_id,
                'category_id' => $question->category_id,
                'type' => $question->type,
                'created_by' => $userId,
            ]);

            $version = Version::query()->create([
                'question_id' => $copy->id,
                'version' => 1,
                'status' => $from->status === VersionStatus::Ready ? VersionStatus::Ready : VersionStatus::Draft,
                'name' => $name,
                'text' => $from->text,
                'general_feedback' => $from->general_feedback,
                'default_mark' => $from->default_mark,
                'content' => $from->content,
                'search_text' => $this->text->forSearch($name).' '.$from->search_text,
                'source' => $isUnapproved ? VersionSource::AiDraft : VersionSource::Copy,
                'created_by' => $userId,
            ]);

            $this->files->copy($from->id, $version->id);
            $copy->tags()->sync($question->tags->modelKeys());
            Question::query()->refreshVersions([$copy->id]);

            return $copy->id;
        });
    }
}
