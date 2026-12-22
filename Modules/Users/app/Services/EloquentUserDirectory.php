<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Data\UserSummaryData;
use Modules\Users\Models\User;

final readonly class EloquentUserDirectory implements UserDirectory
{
    public function __construct(private FormatUserName $formatName) {}

    public function findMany(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $summaries = [];

        foreach (User::query()->selectSummary()->whereKey($ids)->get() as $user) {
            $summaries[$user->id] = new UserSummaryData($user->id, $user->username, $this->formatName->full($user));
        }

        return $summaries;
    }
}
