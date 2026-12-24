<?php

declare(strict_types=1);

namespace Modules\Questions\Actions;

use Modules\Core\Contracts\RichText;
use Modules\Files\Contracts\FileLibrary;
use Modules\Questions\Enums\ImportFailure;
use Modules\Questions\Enums\ImportFormat;
use Modules\Questions\Enums\ImportItemStatus;
use Modules\Questions\Enums\ImportNote;
use Modules\Questions\Enums\ImportStatus;
use Modules\Questions\Enums\TextEncoding;
use Modules\Questions\Import\CategoryPlan;
use Modules\Questions\Import\CheckQuestion;
use Modules\Questions\Import\Encodings;
use Modules\Questions\Import\GiftFile;
use Modules\Questions\Import\MoodleHtml;
use Modules\Questions\Import\MoodleXmlFile;
use Modules\Questions\Import\SourceCategory;
use Modules\Questions\Import\StagedImages;
use Modules\Questions\Import\TemporaryFile;
use Modules\Questions\Import\UnreadableFile;
use Modules\Questions\Models\ImportBatch;
use Modules\Questions\Models\ImportItem;
use Modules\Questions\Models\Question;
use Modules\Questions\Services\QuestionBanks;
use Modules\Questions\Services\QuestionFingerprint;

/**
 * Reads the file of an import and lists every question in it, with what will happen to it. Nothing goes into the bank.
 */
final readonly class ReadImport
{
    private const int MOST_QUESTIONS = 5000;

    private const int CHUNK = 200;

    private const int LONGEST_ID_NUMBER = 100;

    public function __construct(
        private FileLibrary $files,
        private Encodings $encodings,
        private MoodleXmlFile $moodleXml,
        private GiftFile $gift,
        private MoodleHtml $html,
        private CheckQuestion $checkQuestion,
        private QuestionBanks $banks,
        private QuestionFingerprint $fingerprint,
        private RichText $richText,
        private StopImport $stopImport,
    ) {}

    public function handle(int $batchId): void
    {
        $batch = ImportBatch::query()->whereKey($batchId)->where('status', ImportStatus::Parsing)->first();
        $fileId = $batch?->file_id;

        if (! $batch instanceof ImportBatch || $fileId === null) {
            return;
        }

        $upload = new TemporaryFile;
        $text = new TemporaryFile;

        try {
            $this->files->copyTo($fileId, $upload->path);
            $this->refuseArchives($upload->path);
            $encoding = $batch->encoding ?? $this->encodings->detect($upload->path);

            if (! $encoding instanceof TextEncoding) {
                $batch->update(['status' => ImportStatus::AwaitingEncoding, 'samples' => $this->encodings->samples($upload->path)]);

                return;
            }

            $this->encodings->convert($upload->path, $encoding, $text->path);
            $format = $this->format($text->path);
            $this->list($batch, $format, $text->path);

            $batch->update([
                'status' => ImportStatus::PreviewReady,
                'format' => $format,
                'encoding' => $encoding,
                'counts' => ImportItem::query()->ofBatch($batch->id)->countsByStatus(),
            ]);
            $this->files->delete([$fileId]);
        } catch (UnreadableFile $unreadableFile) {
            $this->stopImport->handle($batch->id, $unreadableFile->failure, $unreadableFile->detail);
        }
    }

    /**
     * Course backups (.mbz) and Office files are archives.
     */
    private function refuseArchives(string $path): void
    {
        $start = (string) file_get_contents($path, length: 4);

        throw_if(str_starts_with($start, "PK\x03\x04") || str_starts_with($start, "\x1F\x8B"), UnreadableFile::class, ImportFailure::Archive);
    }

    /**
     * By the contents, because Moodle's own exports are often renamed.
     */
    private function format(string $path): ImportFormat
    {
        return preg_match('/^\s*<(?:\?xml|!--|!DOCTYPE|quiz)/i', (string) file_get_contents($path, length: 1024)) === 1 ? ImportFormat::MoodleXml : ImportFormat::Gift;
    }

    private function list(ImportBatch $batch, ImportFormat $format, string $path): void
    {
        $images = new StagedImages($this->files, $batch->id, (int) $batch->uploaded_by);
        $plan = new CategoryPlan($batch, $this->banks, $this->richText, $this->html, $images);
        $inBank = $this->fingerprint->ofBank($batch->bank_id);
        $idNumbers = array_flip(array_filter(Question::query()->where('bank_id', $batch->bank_id)->whereNotNull('idnumber')->pluck('idnumber')->all(), is_string(...)));
        $inFile = [];
        $category = null;
        $position = 0;
        $rows = [];

        foreach ($format === ImportFormat::MoodleXml ? $this->moodleXml->read($path) : $this->gift->read($path) as $question) {
            if ($question instanceof SourceCategory) {
                $category = $question;

                continue;
            }

            throw_if(++$position > self::MOST_QUESTIONS, UnreadableFile::class, ImportFailure::TooManyQuestions, (string) self::MOST_QUESTIONS);

            $row = $this->checkQuestion->check($question, $images);
            $duplicateOf = null;

            if ($row['payload'] !== null && $row['fingerprint'] !== null) {
                $idNumber = $question->idNumber;

                if ($idNumber !== null && (isset($idNumbers[$idNumber]) || mb_strlen($idNumber) > self::LONGEST_ID_NUMBER)) {
                    $question->notes->add(ImportNote::IdNumberTaken, ['id' => mb_substr($idNumber, 0, self::LONGEST_ID_NUMBER)]);
                    $row['payload']['idnumber'] = null;
                } elseif ($idNumber !== null) {
                    $idNumbers[$idNumber] = true;
                }

                if (isset($inFile[$row['fingerprint']])) {
                    $question->notes->add(ImportNote::SameInFile, ['number' => (string) $inFile[$row['fingerprint']]]);
                }

                $inFile[$row['fingerprint']] ??= $position;
                $duplicateOf = $inBank[$row['fingerprint']] ?? null;
            }

            $categoryId = $plan->place($category, $question->notes);

            $status = match (true) {
                $row['status'] !== ImportItemStatus::Ok => $row['status'],
                $duplicateOf !== null => ImportItemStatus::Duplicate,
                $question->notes->hasWarning() => ImportItemStatus::Warning,
                default => ImportItemStatus::Ok,
            };

            $rows[] = [
                ...$row,
                'batch_id' => $batch->id,
                'position' => $position,
                'line' => $question->line,
                'import_category_id' => $categoryId,
                'status' => $status->value,
                'is_wanted' => in_array($status, [ImportItemStatus::Ok, ImportItemStatus::Warning], true),
                'payload' => $row['payload'] === null ? null : json_encode($row['payload'], JSON_THROW_ON_ERROR),
                'notes' => json_encode($question->notes->all(), JSON_THROW_ON_ERROR),
                'duplicate_of_question_id' => $duplicateOf,
            ];

            if (count($rows) === self::CHUNK) {
                ImportItem::query()->insert($rows);
                $rows = [];
            }
        }

        ImportItem::query()->insert($rows);

        throw_if($position === 0, UnreadableFile::class, ImportFailure::NoQuestions);
    }
}
