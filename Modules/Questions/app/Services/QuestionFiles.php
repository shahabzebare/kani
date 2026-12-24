<?php

declare(strict_types=1);

namespace Modules\Questions\Services;

use Modules\Core\Contracts\RichText;
use Modules\Courses\Contracts\CourseAccess;
use Modules\Courses\Data\CourseAccessData;
use Modules\Files\Contracts\FileLibrary;
use Modules\Files\Contracts\GrantsFileAccess;
use Modules\Questions\Models\ImportFile;
use Modules\Questions\Models\Question;
use Modules\Questions\Models\VersionFile;
use Modules\Users\Enums\Ability;

/**
 * The images inside questions.
 */
final readonly class QuestionFiles implements GrantsFileAccess
{
    public const string TABLE = 'question_version_files';

    public function __construct(
        private FileLibrary $files,
        private RichText $richText,
        private CourseAccess $access,
        private QuestionUses $uses,
    ) {}

    /**
     * Makes the images in these texts the files of a version. An image is a new upload of this person, or one that
     * another question in the same bank already has.
     *
     * @param  list<string>  $texts
     */
    public function sync(Question $question, int $versionId, array $texts, int $userId): void
    {
        $wanted = $this->richText->imageIds(implode('', $texts));
        $old = VersionFile::query()->ofVersions([$versionId])->fileIds();

        $known = $wanted === [] ? [] : VersionFile::query()
            ->whereIn('file_id', $wanted)
            ->whereRelation('version.question', 'bank_id', $question->bank_id)
            ->fileIds();

        $this->files->attach(array_values(array_diff($wanted, $known)), self::TABLE, $userId);

        VersionFile::query()->insertOrIgnore(array_map(
            fn (string $id): array => ['question_version_id' => $versionId, 'file_id' => $id],
            $wanted,
        ));
        VersionFile::query()->ofVersions([$versionId])->whereNotIn('file_id', $wanted)->delete();
        $this->deleteUnused(array_values(array_diff($old, $wanted)));
    }

    public function copy(int $fromVersionId, int $toVersionId): void
    {
        VersionFile::query()->insert(array_map(
            fn (string $id): array => ['question_version_id' => $toVersionId, 'file_id' => $id],
            VersionFile::query()->ofVersions([$fromVersionId])->fileIds(),
        ));
    }

    /**
     * Deletes those of these files that no version has any more.
     *
     * @param  list<string>  $fileIds
     */
    public function deleteUnused(array $fileIds): void
    {
        $this->files->delete(array_values(array_diff($fileIds, VersionFile::query()->whereIn('file_id', $fileIds)->fileIds())));
    }

    public function linkedAs(): string
    {
        return self::TABLE;
    }

    /**
     * Staff open images of their course's bank. Students open those of questions they were given.
     */
    public function canOpen(string $fileId, int $userId): bool
    {
        $links = VersionFile::query()->where('file_id', $fileId)->with('version.question.bank')->get();
        $courseIds = [];
        $versionIds = [];

        foreach ($links as $link) {
            $versionIds[] = $link->question_version_id;
            $courseIds[] = $link->version->question->bank->course_id;
        }

        // An image of an import that a teacher is looking through.
        foreach (ImportFile::query()->where('file_id', $fileId)->with('batch.bank')->get() as $staged) {
            $courseIds[] = $staged->batch->bank->course_id;
        }

        foreach (array_unique(array_filter($courseIds)) as $courseId) {
            $course = $this->access->course($courseId, $userId);

            if ($course instanceof CourseAccessData && $course->can(Ability::PreviewQuizzes)) {
                return true;
            }
        }

        return $this->uses->shows($versionIds, $userId);
    }
}
