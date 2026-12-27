<?php

declare(strict_types=1);

namespace Modules\Sis\Services;

use Modules\Sis\Enums\RowStatus;
use Modules\Sis\Models\Upload;
use Modules\Sis\Models\UploadRow;
use Modules\Users\Contracts\ProvidesAccountGroups;
use Modules\Users\Data\AccountGroupData;

/**
 * Lets staff activate the accounts that one upload made together.
 */
final readonly class UploadedAccountGroup implements ProvidesAccountGroups
{
    public const string KEY = 'upload';

    public function key(): string
    {
        return self::KEY;
    }

    public function find(int $id): ?AccountGroupData
    {
        $upload = Upload::query()->find($id);

        if (! $upload instanceof Upload) {
            return null;
        }

        $userIds = UploadRow::query()->of($id)->where('status', RowStatus::Created)->pluck('user_id')->all();

        return new AccountGroupData($upload->file_name, array_values(array_filter($userIds, is_int(...))));
    }
}
