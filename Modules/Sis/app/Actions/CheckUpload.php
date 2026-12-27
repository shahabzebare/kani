<?php

declare(strict_types=1);

namespace Modules\Sis\Actions;

use Illuminate\Database\Eloquent\Collection;
use Modules\Sis\Enums\RowNote;
use Modules\Sis\Enums\RowStatus;
use Modules\Sis\Enums\UploadStatus;
use Modules\Sis\Models\Upload;
use Modules\Sis\Models\UploadRow;
use Modules\Sis\Upload\ReadRow;
use Modules\Sis\Upload\RowIndex;
use Modules\Users\Contracts\UploadsAccounts;
use Modules\Users\Data\AccountNote;
use Modules\Users\Data\AccountPlan;
use Modules\Users\Data\UploadedPerson;

/**
 * Looks at every row of an upload and writes down what it would do. No account changes.
 *
 * @phpstan-import-type Note from RowIndex
 */
final readonly class CheckUpload
{
    private const int CHUNK = 500;

    public function __construct(
        private ReadRow $readRow,
        private UploadsAccounts $accounts,
    ) {}

    public function handle(int $uploadId): void
    {
        $upload = Upload::query()->whereKey($uploadId)->where('status', UploadStatus::Reading)->first();

        if (! $upload instanceof Upload || $upload->uploaded_by === null) {
            return;
        }

        $index = new RowIndex;

        foreach ($this->rows($upload) as $row) {
            $person = $this->readRow->person($upload, $row->cells);

            if ($this->readRow->problem($upload, $row->cells) === null) {
                $index->add($row->row_number, $person, $this->accounts->keys($person));
            }
        }

        UploadRow::query()->of($upload->id)->chunkById(self::CHUNK, function (Collection $rows) use ($upload, $index): void {
            $this->check($upload, array_values($rows->all()), $index);
        });

        $upload->update(['status' => UploadStatus::Ready, 'likely_digits' => $index->likelyDigits()]);
    }

    /**
     * @return iterable<UploadRow>
     */
    private function rows(Upload $upload): iterable
    {
        return UploadRow::query()->of($upload->id)->select(['row_number', 'cells'])->lazyById(self::CHUNK);
    }

    /**
     * @param  list<UploadRow>  $rows
     */
    private function check(Upload $upload, array $rows, RowIndex $index): void
    {
        $results = [];
        $people = [];
        $notes = [];

        foreach ($rows as $row) {
            $number = $row->row_number;
            $person = $this->readRow->person($upload, $row->cells);
            $keys = $this->accounts->keys($person);
            $problem = $this->readRow->problem($upload, $row->cells) ?? $index->conflict($number, $keys);

            if ($problem !== null) {
                $status = $problem['code'] === RowNote::RowRepeated->value ? RowStatus::LeftOut : RowStatus::Error;
                $results[$number] = $this->result($upload, $row, $person, $status, [$problem]);

                continue;
            }

            [$people[$number], $notes[$number]] = $index->adjust($person, $keys);
        }

        $plans = $this->accounts->check(array_values($people), (int) $upload->uploaded_by);
        $byNumber = array_combine(array_keys($people), $plans);

        foreach ($rows as $row) {
            $number = $row->row_number;

            if (isset($byNumber[$number])) {
                $plan = $byNumber[$number];
                $results[$number] = $this->result($upload, $row, $people[$number], RowStatus::from($plan->action->value), [
                    ...array_map(fn (AccountNote $note): array => ['code' => $note->code->value, 'params' => $note->params], $plan->notes),
                    ...$notes[$number],
                ], $plan);
            }
        }

        UploadRow::query()->store(array_values($results));
    }

    /**
     * @param  list<Note>  $notes
     * @return array<string, mixed>
     */
    private function result(Upload $upload, UploadRow $row, UploadedPerson $person, RowStatus $status, array $notes, ?AccountPlan $plan = null): array
    {
        $json = JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE;

        return [
            'upload_id' => $upload->id,
            'row_number' => $row->row_number,
            'cells' => json_encode($row->cells, $json),
            'person' => json_encode($person, $json),
            'status' => $status->value,
            'notes' => json_encode($notes, $json),
            'changes' => json_encode($plan->changes ?? [], $json | JSON_FORCE_OBJECT),
            'fingerprint' => $plan?->fingerprint,
            'user_id' => $plan?->userId,
        ];
    }
}
