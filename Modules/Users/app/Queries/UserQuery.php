<?php

declare(strict_types=1);

namespace Modules\Users\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Users\Data\Reach;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Models\User;
use Modules\Users\Services\NormaliseText;

/**
 * Every reusable condition on users lives here, not in scopes on the model.
 *
 * @extends Builder<User>
 */
final class UserQuery extends Builder
{
    public const array NAME_COLUMNS = [
        'given_name', 'father_name', 'grandfather_name', 'family_name',
        'given_name_latin', 'father_name_latin', 'grandfather_name_latin', 'family_name_latin',
    ];

    /**
     * Only the columns behind UserSummaryData.
     */
    public function selectSummary(): self
    {
        return $this->select(['id', 'username', 'student_number', 'status', ...self::NAME_COLUMNS]);
    }

    public function active(): self
    {
        return $this->where('status', AccountStatus::Active);
    }

    /**
     * Matches every word anywhere in the names, numbers, username, email or phone, using the trigram index.
     */
    public function matching(string $text): self
    {
        $words = array_filter(explode(' ', new NormaliseText()->forSearch($text)), fn (string $word): bool => $word !== '');

        foreach ($words as $word) {
            $this->where('name_search', 'like', '%'.addcslashes($word, '\\%_').'%');
        }

        return $this;
    }

    public function within(Reach $reach): self
    {
        return $reach->everywhere ? $this : $this->whereIn('home_org_unit_id', $reach->orgUnitIds);
    }

    /**
     * Class lists in Iraq are sorted by a person's own name first. The ICU rules sort Kurdish and Arabic letters
     * properly, whatever language the database was created with.
     */
    public function orderByName(): self
    {
        foreach (['given_name', 'father_name', 'grandfather_name', 'family_name'] as $column) {
            $this->orderByRaw("{$column} collate \"und-x-icu\"");
        }

        return $this->orderBy('id');
    }
}
