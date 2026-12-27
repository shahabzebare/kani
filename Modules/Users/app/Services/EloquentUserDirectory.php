<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Modules\Core\Contracts\SearchText;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Data\UserPageData;
use Modules\Users\Data\UserSummaryData;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Models\User;

final readonly class EloquentUserDirectory implements UserDirectory
{
    public function __construct(
        private FormatUserName $formatName,
        private SearchText $searchText,
        private BuildSearchText $buildSearchText,
    ) {}

    public function findMany(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return array_column($this->summaries(User::query()->selectSummary()->whereIntegerInRaw('id', $ids)->get()->all()), null, 'id');
    }

    public function page(array $ids, string $search = '', int $page = 1, int $perPage = 25, bool $namesOnly = false): UserPageData
    {
        if ($ids === []) {
            return new UserPageData([], 0);
        }

        $people = User::query()->whereIntegerInRaw('id', $ids)->matching($search);
        $words = $namesOnly ? $this->searchText->words($search) : [];

        if ($words !== []) {
            // The search text also holds numbers and addresses, so look at the names of those it found. A course has
            // a few hundred people at most.
            $named = array_values(array_filter(
                $people->selectSummary()->orderByName()->get()->all(),
                fn (User $user): bool => array_all($words, fn (string $word): bool => str_contains($this->buildSearchText->names($user), $word)),
            ));

            return new UserPageData($this->summaries(array_slice($named, ($page - 1) * $perPage, $perPage)), count($named));
        }

        $total = $people->count();

        return new UserPageData(
            $this->summaries($people->selectSummary()->orderByName()->forPage($page, $perPage)->get()->all()),
            $total,
        );
    }

    public function search(string $text, int $limit = 20): array
    {
        if ($this->searchText->words($text) === []) {
            return [];
        }

        return $this->summaries(User::query()->selectSummary()->active()->matching($text)->orderByName()->limit($limit)->get()->all());
    }

    public function searchAmong(array $ids, string $text, int $limit = 20): array
    {
        if ($ids === [] || $this->searchText->words($text) === []) {
            return [];
        }

        return $this->summaries(User::query()->selectSummary()->whereIntegerInRaw('id', $ids)->matching($text)->bestFirst($text)->limit($limit)->get()->all());
    }

    /**
     * @param  array<int, User>  $users
     * @return list<UserSummaryData>
     */
    private function summaries(array $users): array
    {
        return array_values(array_map(fn (User $user): UserSummaryData => new UserSummaryData(
            id: $user->id,
            username: $user->username,
            name: $this->formatName->full($user),
            initials: $this->formatName->initials($user),
            studentNumber: $user->student_number,
            isActive: $user->status === AccountStatus::Active,
        ), $users));
    }
}
