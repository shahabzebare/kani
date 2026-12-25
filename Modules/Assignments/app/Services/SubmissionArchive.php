<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Illuminate\Validation\ValidationException;
use Modules\Assignments\Enums\SubmissionStatus;
use Modules\Assignments\Models\AssignmentSubmission;
use Modules\Assignments\Queries\AssignmentSubmissionQuery;
use Modules\Files\Contracts\FileLibrary;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Data\UserSummaryData;
use Modules\Users\Enums\Ability;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipStream\ZipStream;

/**
 * Everything that was handed in for an assignment as one ZIP file, with a folder for each student. It is made while it
 * is sent, so it never takes space on the server.
 */
final readonly class SubmissionArchive
{
    private const int MAX_BYTES = 4 * 1024 ** 3;

    public function __construct(
        private FileLibrary $files,
        private UserDirectory $users,
    ) {}

    /**
     * @param  list<int>|null  $within  limits it to these people
     *
     * @throws ValidationException
     */
    public function download(OpenAssignment $open, ?array $within): StreamedResponse
    {
        $submissions = AssignmentSubmission::query()
            ->where('assignment_id', $open->assignment->id)
            ->where('is_latest', true)
            ->where('status', SubmissionStatus::Submitted)
            ->when($within !== null, fn (AssignmentSubmissionQuery $query): AssignmentSubmissionQuery => $query->whereIntegerInRaw('student_id', $within ?? []))
            ->with('files')
            ->orderBy('id')
            ->get()
            ->all();

        throw_if($submissions === [], ValidationException::withMessages(['download' => __('assignments.download.empty')]));

        $folders = $this->folders($open, array_values($submissions));
        $paths = $this->paths($submissions, $folders);

        return response()->streamDownload(function () use ($submissions, $folders, $paths): void {
            $zip = new ZipStream(sendHttpHeaders: false);

            foreach ($submissions as $submission) {
                if ($submission->online_text !== null) {
                    $zip->addFile($folders[$submission->student_id].'/text.html', '<!doctype html><meta charset="utf-8">'.$submission->online_text);
                }
            }

            foreach ($this->files->streams(array_keys($paths)) as $id => $stream) {
                $zip->addFileFromStream($paths[$id], $stream);
                fclose($stream);
            }

            $zip->finish();
        }, $this->safe("{$open->course->code} {$open->item->title}").'.zip', ['Content-Type' => 'application/zip']);
    }

    /**
     * @param  list<AssignmentSubmission>  $submissions
     * @return array<int, string> keyed by student id
     */
    private function folders(OpenAssignment $open, array $submissions): array
    {
        $people = $this->users->findMany(array_map(fn (AssignmentSubmission $submission): int => $submission->student_id, $submissions));
        $identified = $open->course->can(Ability::ViewMemberIdentity);

        // Two students may have the same name, and the number may be missing. The id makes every folder a different one.
        return array_map(fn (UserSummaryData $person): string => $this->safe($identified && $person->studentNumber !== null
            ? "{$person->name} {$person->studentNumber}"
            : "{$person->name} {$person->id}"), $people);
    }

    /**
     * @param  array<AssignmentSubmission>  $submissions
     * @param  array<int, string>  $folders
     * @return array<string, string> keyed by file id
     *
     * @throws ValidationException
     */
    private function paths(array $submissions, array $folders): array
    {
        $folderOf = [];

        foreach ($submissions as $submission) {
            foreach ($submission->files as $file) {
                $folderOf[$file->file_id] = $folders[$submission->student_id];
            }
        }

        $paths = [];
        $bytes = 0;

        foreach ($this->files->findMany(array_keys($folderOf)) as $id => $file) {
            $path = $folderOf[$id].'/'.$this->safe($file->name);
            // The second "report.pdf" of a student becomes "2 report.pdf".
            $paths[$id] = in_array($path, $paths, true) ? $folderOf[$id].'/'.count($paths).' '.$this->safe($file->name) : $path;
            $bytes += $file->sizeBytes;
        }

        throw_if($bytes > self::MAX_BYTES, ValidationException::withMessages(['download' => __('assignments.download.too_big')]));

        return $paths;
    }

    /**
     * A name that every system can unpack.
     */
    private function safe(string $name): string
    {
        return mb_trim((string) preg_replace('~[\\\\/:*?"<>|\p{C}]+~u', ' ', $name), " .\n\r\t");
    }
}
