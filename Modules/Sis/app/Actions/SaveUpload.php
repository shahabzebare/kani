<?php

declare(strict_types=1);

namespace Modules\Sis\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Sis\Enums\RowStatus;
use Modules\Sis\Enums\UploadStatus;
use Modules\Sis\Models\Upload;
use Modules\Sis\Models\UploadRow;
use Modules\Users\Contracts\UploadsAccounts;
use Modules\Users\Data\AccountNote;
use Modules\Users\Data\AccountPlan;
use Modules\Users\Data\UploadedPerson;
use Modules\Users\Enums\UploadAction;

/**
 * Creates and updates the accounts of an upload, a few hundred in one transaction. Each group is saved together with its
 * rows, so that after a stop the next try goes on where this one ended.
 */
final readonly class SaveUpload
{
    /** The result stays this long, to activate the accounts and to look something up. */
    public const int KEEP_DAYS = 30;

    private const int CHUNK = 500;

    public function __construct(private UploadsAccounts $accounts) {}

    public function handle(int $uploadId, bool $updates): void
    {
        $wanted = $updates ? [RowStatus::Create, RowStatus::Update] : [RowStatus::Create];

        while ($this->saveGroup($uploadId, $wanted)) {
            // The rows that are saved have another status now.
        }

        DB::transaction(function () use ($uploadId): void {
            $upload = Upload::query()->lockedAt($uploadId, UploadStatus::Saving);

            if ($upload instanceof Upload) {
                UploadRow::query()->of($uploadId)->where('status', RowStatus::Update)->update(['status' => RowStatus::LeftOut]);
                $upload->update(['status' => UploadStatus::Done, 'expires_at' => now()->addDays(self::KEEP_DAYS)]);
            }
        });
    }

    /**
     * @param  list<RowStatus>  $wanted
     * @return bool false when there was nothing left
     */
    private function saveGroup(int $uploadId, array $wanted): bool
    {
        return DB::transaction(function () use ($uploadId, $wanted): bool {
            $upload = Upload::query()->lockedAt($uploadId, UploadStatus::Saving);
            $staffId = $upload?->uploaded_by;

            if ($staffId === null) {
                return false;
            }

            $rows = array_values(UploadRow::query()->of($uploadId)->whereIn('status', $wanted)->inOrder()->limit(self::CHUNK)->get()->all());

            if ($rows === []) {
                return false;
            }

            $plans = $this->accounts->save(
                array_map(fn (UploadRow $row): UploadedPerson => new UploadedPerson(...$row->person ?? []), $rows),
                array_map(fn (UploadRow $row): string => (string) $row->fingerprint, $rows),
                $staffId,
            );
            UploadRow::query()->store(array_map($this->result(...), $rows, $plans));

            return true;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function result(UploadRow $row, AccountPlan $plan): array
    {
        $json = JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE;
        $isError = $plan->action === UploadAction::Error;
        $notes = array_map(fn (AccountNote $note): array => ['code' => $note->code->value, 'params' => $note->params], $plan->notes);

        return [
            'upload_id' => $row->upload_id,
            'row_number' => $row->row_number,
            'cells' => json_encode($row->cells, $json),
            'person' => json_encode($row->person, $json),
            'status' => match ($plan->action) {
                UploadAction::Create => RowStatus::Created->value,
                UploadAction::Update => RowStatus::Updated->value,
                UploadAction::Unchanged => RowStatus::Unchanged->value,
                UploadAction::Error => RowStatus::Error->value,
            },
            'notes' => json_encode($isError ? $notes : $row->notes, $json),
            'changes' => json_encode($isError ? [] : $row->changes, $json | JSON_FORCE_OBJECT),
            'fingerprint' => $row->fingerprint,
            'user_id' => $plan->userId ?? $row->user_id,
        ];
    }
}
