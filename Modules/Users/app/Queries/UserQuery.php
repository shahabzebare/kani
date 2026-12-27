<?php

declare(strict_types=1);

namespace Modules\Users\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Core\Contracts\SearchText;
use Modules\Users\Data\Reach;
use Modules\Users\Enums\AccountFilter;
use Modules\Users\Enums\AccountSource;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Enums\TokenPurpose;
use Modules\Users\Models\AccountToken;
use Modules\Users\Models\StaffRoleAssignment;
use Modules\Users\Models\User;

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
     * Finds the account behind a normalised sign-in identifier. If it fits several accounts in different ways, the
     * username wins, then the student number, the staff number and the email.
     */
    public function findByIdentifier(string $identifier): ?User
    {
        // Numbers keep the case they were issued in, so try the usual spellings against the index.
        $numbers = [$identifier, mb_strtoupper($identifier)];

        return $this
            ->where('username', $identifier)
            ->orWhereIn('student_number', $numbers)
            ->orWhereIn('staff_number', $numbers)
            ->orWhere(fn (self $query): self => $query->hasEmail($identifier))
            ->orderByRaw('case when username = ? then 1 when student_number in (?, ?) then 2 when staff_number in (?, ?) then 3 else 4 end', [$identifier, ...$numbers, ...$numbers])
            ->first();
    }

    /**
     * Accounts that the student system manages and that are not suspended or archived.
     */
    public function openFromStudentSystem(): self
    {
        return $this
            ->where('managed_by', AccountSource::Sis)
            ->whereNotNull('sis_person_id')
            ->whereIn('status', [AccountStatus::Active, AccountStatus::Pending]);
    }

    /**
     * New accounts without a password that staff may activate in groups. People with a site-wide role are left out: a
     * slip of paper is no way to hand somebody the whole university, and registrars may not manage them.
     */
    public function awaitingActivation(): self
    {
        $siteWide = array_filter(StaffRole::cases(), fn (StaffRole $role): bool => $role->isSiteWide());

        return $this
            ->where('status', AccountStatus::Pending)
            ->whereNotIn('id', StaffRoleAssignment::query()->whereIn('role', $siteWide)->select('user_id'));
    }

    /**
     * Without those who have an activation code or link that still works.
     */
    public function withoutUsableActivation(): self
    {
        return $this->whereNotIn('id', AccountToken::query()->usable(TokenPurpose::Activation)->select('user_id'));
    }

    public function hasEmail(string $email): self
    {
        return $this->where('email', $email)->whereNull('anonymised_at');
    }

    /**
     * One of the quick filters above the list of accounts. Archived accounts only show up when asked for.
     */
    public function filtered(AccountFilter $filter): self
    {
        if ($filter === AccountFilter::Archived) {
            return $this->where('status', AccountStatus::Archived);
        }

        $this->where('status', '<>', AccountStatus::Archived);

        return match ($filter) {
            AccountFilter::All => $this,
            AccountFilter::Students => $this->whereNotNull('student_number'),
            AccountFilter::Staff => $this->whereNotNull('staff_number'),
            AccountFilter::Pending => $this->where('status', AccountStatus::Pending),
            AccountFilter::Suspended => $this->where('status', AccountStatus::Suspended),
            AccountFilter::NeverSignedIn => $this->whereNull('last_login_at'),
        };
    }

    /**
     * Matches every word anywhere in the names, numbers, username, email or phone, using the trigram index.
     */
    public function matching(string $text): self
    {
        foreach (resolve(SearchText::class)->words($text) as $word) {
            $this->where('name_search', 'like', '%'.addcslashes($word, '\\%_').'%');
        }

        return $this;
    }

    /**
     * The best matches first, for a short list while a name is typed: a number or username typed in full, then names
     * that start with the first word, then names with a later part that does.
     */
    public function bestFirst(string $text): self
    {
        $first = addcslashes(resolve(SearchText::class)->words($text)[0] ?? '', '\\%_');
        $exact = mb_trim($text);

        return $this
            ->orderByRaw(
                'case when username = ? or student_number = ? or staff_number = ? then 0 when name_search like ? then 1 when name_search like ? then 2 else 3 end',
                [$exact, $exact, $exact, "{$first}%", "% {$first}%"],
            )
            ->orderByName();
    }

    /**
     * @return array<int, int> the number of accounts that are not archived, by home unit
     */
    public function countPerUnit(): array
    {
        $counts = $this->toBase()
            ->where('status', '<>', AccountStatus::Archived->value)
            ->whereNotNull('home_org_unit_id')
            ->groupBy('home_org_unit_id')
            ->selectRaw('home_org_unit_id, count(*) as people')
            ->pluck('people', 'home_org_unit_id');

        return $counts->mapWithKeys(fn (mixed $people, mixed $unit): array => is_int($people) && is_int($unit) ? [$unit => $people] : [])->all();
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
