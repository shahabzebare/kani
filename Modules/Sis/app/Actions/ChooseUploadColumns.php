<?php

declare(strict_types=1);

namespace Modules\Sis\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Sis\Data\UploadColumnsData;
use Modules\Sis\Enums\RowStatus;
use Modules\Sis\Enums\UploadField;
use Modules\Sis\Enums\UploadStatus;
use Modules\Sis\Jobs\RunReadUpload;
use Modules\Sis\Models\Upload;
use Modules\Sis\Models\UploadRow;
use Modules\Sis\Services\UploadUnit;

/**
 * Changes how the rows of a file are read, and checks all of them again.
 */
final readonly class ChooseUploadColumns
{
    public function __construct(private UploadUnit $unit) {}

    public function handle(int $uploadId, UploadColumnsData $form, int $userId): void
    {
        DB::transaction(function () use ($uploadId, $form, $userId): void {
            $upload = Upload::query()->lockedAt($uploadId, UploadStatus::AwaitingColumns, UploadStatus::Ready);

            // What is saved already stays as it was read.
            if (! $upload instanceof Upload || UploadRow::query()->of($uploadId)->whereIn('status', [RowStatus::Created, RowStatus::Updated])->exists()) {
                return;
            }

            $this->unit->check($form->unitId, $userId);
            $this->check($upload, $form->fields);

            $upload->update([
                'fields' => $form->fields,
                'default_unit_id' => $form->unitId,
                'student_digits' => $form->studentDigits,
                'staff_digits' => $form->staffDigits,
                'status' => UploadStatus::Reading,
                'failure_code' => null,
            ]);
            dispatch(new RunReadUpload($upload->id));
        });
    }

    /**
     * @param  list<value-of<UploadField>|null>  $fields
     */
    private function check(Upload $upload, array $fields): void
    {
        $used = array_filter($fields, is_string(...));

        $problem = match (true) {
            count($fields) !== count($upload->headers), count($used) !== count(array_unique($used)) => __('sis.upload.columns_twice'),
            array_intersect($used, array_map(fn (UploadField $field): string => $field->value, UploadField::identifying())) === [] => __('sis.upload.columns_number'),
            default => null,
        };

        if ($problem !== null) {
            throw ValidationException::withMessages(['fields' => $problem]);
        }
    }
}
